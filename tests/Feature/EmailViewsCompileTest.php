<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class EmailViewsCompileTest extends TestCase
{
    public function test_every_email_view_compiles_to_valid_php(): void
    {
        $files = File::allFiles(resource_path('views/emails'));
        $this->assertNotEmpty($files);

        $bad = [];
        foreach ($files as $file) {
            $php = Blade::compileString(File::get($file->getPathname()));
            $tmp = tempnam(sys_get_temp_dir(), 'blade').'.php';
            File::put($tmp, $php);
            $out = [];
            exec('php -l '.escapeshellarg($tmp).' 2>&1', $out, $code);
            File::delete($tmp);
            if ($code !== 0) {
                $bad[] = $file->getRelativePathname().': '.trim(implode(' ', $out));
            }
        }

        $this->assertSame([], $bad, "Views that do not compile:\n".implode("\n", $bad));
    }
}
