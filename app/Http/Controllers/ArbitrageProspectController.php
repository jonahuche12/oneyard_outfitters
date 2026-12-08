<?php

namespace App\Http\Controllers;

use App\Actions\Arbitrage\ConvertArbitrageProspect;
use App\Actions\Arbitrage\RejectArbitrageProspect;
use App\Models\ArbitrageProspect;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ArbitrageProspectController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', ArbitrageProspect::class);

        $search = trim(mb_substr((string) $request->query('q', ''), 0, 100));
        $status = (string) $request->query('status', '');
        $filter = in_array($status, [ArbitrageProspect::STATUS_CONVERTED, ArbitrageProspect::STATUS_REJECTED], true) ? $status : 'all';

        $pending = $this->search(ArbitrageProspect::query()->where('status', ArbitrageProspect::STATUS_NEW), $search)
            ->oldest()
            ->get();

        $decided = $this->search(
            ArbitrageProspect::query()
                ->with(['reviewer', 'user'])
                ->where('status', '!=', ArbitrageProspect::STATUS_NEW)
                ->when($filter !== 'all', fn ($q) => $q->where('status', $filter)),
            $search
        )
            ->latest('reviewed_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return response()->view('arbitrage.prospects.index', [
            'pending' => $pending,
            'decided' => $decided,
            'search' => $search,
            'filter' => $filter,
            'counts' => ArbitrageProspect::query()->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status'),
        ])->header('Cache-Control', 'no-store, private');
    }

    /** Matches name, email or WhatsApp (digits only for the number). Wildcards typed by the user are escaped. */
    private function search($query, string $search)
    {
        if ($search === '') {
            return $query;
        }

        $like = '%'.addcslashes($search, '\\%_').'%';
        $digits = preg_replace('/\D+/', '', $search);

        return $query->where(function ($q) use ($like, $digits) {
            $q->where('full_name', 'like', $like)->orWhere('email', 'like', $like);

            if (strlen($digits) >= 3) {
                $q->orWhere('whatsapp', 'like', '%'.$digits.'%');
            }
        });
    }

    public function convert(ArbitrageProspect $prospect, ConvertArbitrageProspect $action): RedirectResponse
    {
        $action->execute(auth()->user(), $prospect);

        return redirect()->route('arbitrage.prospects.index')
            ->with('success', $prospect->full_name.' now has an arbitrage account. An invitation to set a password has been sent.');
    }

    public function reject(Request $request, ArbitrageProspect $prospect, RejectArbitrageProspect $action): RedirectResponse
    {
        $action->execute($request->user(), $prospect, $request->input('reason'));

        return redirect()->route('arbitrage.prospects.index')
            ->with('success', 'The request from '.$prospect->full_name.' was rejected.');
    }
}
