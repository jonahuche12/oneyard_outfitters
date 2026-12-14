<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    /**
     * Seed the application's initial roles and permissions.
     */
    public function run(): void
    {
        $permissions = [
            /*
             * Staff / User Management
             */
            [
                'name' => 'View Users',
                'slug' => 'users.view',
                'description' => 'View internal staff user accounts.',
            ],
            [
                'name' => 'Create Users',
                'slug' => 'users.create',
                'description' => 'Create internal staff user accounts.',
            ],
            [
                'name' => 'Update Users',
                'slug' => 'users.update',
                'description' => 'Update internal staff user accounts.',
            ],
            [
                'name' => 'Activate Users',
                'slug' => 'users.activate',
                'description' => 'Activate inactive staff user accounts.',
            ],
            [
                'name' => 'Deactivate Users',
                'slug' => 'users.deactivate',
                'description' => 'Deactivate active staff user accounts.',
            ],
            [
                'name' => 'Assign User Roles',
                'slug' => 'users.assign-roles',
                'description' => 'Assign existing roles to staff user accounts.',
            ],

            /*
             * Organizations
             */
            [
                'name' => 'View Organizations',
                'slug' => 'organizations.view',
                'description' => 'View organization records.',
            ],
            [
                'name' => 'Create Organizations',
                'slug' => 'organizations.create',
                'description' => 'Create organization records.',
            ],
            [
                'name' => 'Update Organizations',
                'slug' => 'organizations.update',
                'description' => 'Update organization records.',
            ],
            [
                'name' => 'Delete Organizations',
                'slug' => 'organizations.delete',
                'description' => 'Delete organization records.',
            ],
            [
                'name' => 'Export Organization Data',
                'slug' => 'organizations.export',
                'description' => 'Export organization intelligence data for authorized analysis.',
            ],

            /*
             * Contacts
             */
            [
                'name' => 'View Contacts',
                'slug' => 'contacts.view',
                'description' => 'View organization contact records.',
            ],
            [
                'name' => 'Create Contacts',
                'slug' => 'contacts.create',
                'description' => 'Create organization contact records.',
            ],
            [
                'name' => 'Update Contacts',
                'slug' => 'contacts.update',
                'description' => 'Update organization contact records.',
            ],
            [
                'name' => 'Update Contact Notes',
                'slug' => 'contacts.update-notes',
                'description' => 'Update the current notes field on organization contact records.',
            ],
            [
                'name' => 'Activate Contacts',
                'slug' => 'contacts.activate',
                'description' => 'Activate organization contact records.',
            ],
            [
                'name' => 'Deactivate Contacts',
                'slug' => 'contacts.deactivate',
                'description' => 'Deactivate organization contact records.',
            ],
            [
                'name' => 'Delete Contacts',
                'slug' => 'contacts.delete',
                'description' => 'Delete organization contact records.',
            ],
            [
                'name' => 'View Contact Notes',
                'slug' => 'contact-notes.view',
                'description' => 'View historical interaction notes for organization contacts.',
            ],
            [
                'name' => 'Create Contact Notes',
                'slug' => 'contact-notes.create',
                'description' => 'Record historical interaction notes for organization contacts.',
            ],
            [
                'name' => 'Update Contact Notes',
                'slug' => 'contact-notes.update',
                'description' => 'Update historical interaction notes for organization contacts.',
            ],
            [
                'name' => 'Delete Contact Notes',
                'slug' => 'contact-notes.delete',
                'description' => 'Delete historical interaction notes for organization contacts.',
            ],

            /*
             * Requirements
             */
            [
                'name' => 'View Requirements',
                'slug' => 'requirements.view',
                'description' => 'View organization requirements and specifications.',
            ],
            [
                'name' => 'Create Requirements',
                'slug' => 'requirements.create',
                'description' => 'Create organization requirements and specifications.',
            ],
            [
                'name' => 'Update Requirements',
                'slug' => 'requirements.update',
                'description' => 'Update organization requirements and specifications.',
            ],

            /*
             * Quotations
             */
            [
                'name' => 'View Quotations',
                'slug' => 'quotations.view',
                'description' => 'View quotations.',
            ],
            [
                'name' => 'Create Quotations',
                'slug' => 'quotations.create',
                'description' => 'Create quotations.',
            ],
            [
                'name' => 'Update Quotations',
                'slug' => 'quotations.update',
                'description' => 'Update quotations.',
            ],
            [
                'name' => 'Send Quotations',
                'slug' => 'quotations.send',
                'description' => 'Send quotations to organizations.',
            ],
            [
                'name' => 'Cancel Quotations',
                'slug' => 'quotations.cancel',
                'description' => 'Cancel quotations.',
            ],

            /*
             * Orders
             */
            [
                'name' => 'View Orders',
                'slug' => 'orders.view',
                'description' => 'View orders.',
            ],
            [
                'name' => 'Create Orders',
                'slug' => 'orders.create',
                'description' => 'Create orders.',
            ],
            [
                'name' => 'Update Orders',
                'slug' => 'orders.update',
                'description' => 'Update orders.',
            ],
            [
                'name' => 'Approve Orders',
                'slug' => 'orders.approve',
                'description' => 'Approve orders for fulfillment.',
            ],
            [
                'name' => 'Assign Orders',
                'slug' => 'orders.assign',
                'description' => 'Assign approved orders to production coordinators.',
            ],

            /*
             * Suppliers
             */
            [
                'name' => 'View Suppliers',
                'slug' => 'suppliers.view',
                'description' => 'View supplier records.',
            ],
            [
                'name' => 'Create Suppliers',
                'slug' => 'suppliers.create',
                'description' => 'Create supplier records.',
            ],
            [
                'name' => 'Update Suppliers',
                'slug' => 'suppliers.update',
                'description' => 'Update supplier records.',
            ],

            /*
             * Procurement
             */
            [
                'name' => 'View Procurement',
                'slug' => 'procurement.view',
                'description' => 'View procurement requirements and records.',
            ],
            [
                'name' => 'Manage Procurement',
                'slug' => 'procurement.manage',
                'description' => 'Create and manage procurement activities.',
            ],

            /*
             * Production
             */
            [
                'name' => 'View Production',
                'slug' => 'production.view',
                'description' => 'View production records and progress.',
            ],
            [
                'name' => 'Manage Production',
                'slug' => 'production.manage',
                'description' => 'Create and manage production activities.',
            ],
            [
                'name' => 'Manage Measurement Eligibility',
                'slug' => 'measurements.eligibility.manage',
                'description' => 'Decide whether order items require body measurements.',
            ],
            [
                'name' => 'Manage Measurement Links',
                'slug' => 'measurements.links.manage',
                'description' => 'Issue and revoke customer measurement links for orders.',
            ],
            [
                'name' => 'Review Measurements',
                'slug' => 'measurements.review',
                'description' => 'Accept submitted measurements or request corrections.',
            ],

            /*
             * Stores & Inventory
             */
            [
                'name' => 'Manage Stores',
                'slug' => 'stores.manage',
                'description' => 'Create stores and assign, reassign or remove store staff.',
            ],
            [
                'name' => 'Review Store Remittances',
                'slug' => 'stores.remittances.review',
                'description' => 'Confirm or reject remissions of store closing balances to finance.',
            ],
            [
                'name' => 'Finalize store pools',
                'slug' => 'stores.pools.finalize',
                'description' => 'Finalize store finance pool cycles',
            ],
            [
                'name' => 'Confirm daily store reserve transfers',
                'slug' => 'stores.reserve.confirm',
                'description' => 'Confirm that a store\'s daily reserve has been transferred to the right account.',
            ],
            [
                'name' => 'Spend store reserve',
                'slug' => 'stores.reserve.spend',
                'description' => 'Record spends from a store finance-pool reserve and reverse them.',
            ],
            [
                'name' => 'Use arbitrage partner area',
                'slug' => 'arbitrage.partner',
                'description' => 'View own principal, deposits and earnings, declare deposits and reinvest earnings.',
            ],
            [
                'name' => 'Confirm arbitrage deposits',
                'slug' => 'arbitrage.deposits.confirm',
                'description' => 'Confirm or reject partner deposits.',
            ],
            [
                'name' => 'Finalize arbitrage pools',
                'slug' => 'arbitrage.pools.finalize',
                'description' => 'Finalize weekly arbitrage pools.',
            ],
            [
                'name' => 'Manage arbitrage partners',
                'slug' => 'arbitrage.partners.manage',
                'description' => 'Enrol partners and record deposits on a partner\'s behalf.',
            ],
            [
                'name' => 'View arbitrage',
                'slug' => 'arbitrage.view',
                'description' => 'View all arbitrage partners, deposits and pools.',
            ],
            [
                'name' => 'Review arbitrage KYC',
                'slug' => 'arbitrage.kyc.review',
                'description' => 'Review partner identity (KYC) submissions and see the full identity numbers.',
            ],
            [
                'name' => 'Manage arbitrage prospects',
                'slug' => 'arbitrage.prospects.manage',
                'description' => 'Review arbitrage interest submissions and convert them to partner accounts or reject them. Super-admin only.',
            ],
            [
                'name' => 'Release arbitrage principal',
                'slug' => 'arbitrage.principal.release',
                'description' => 'Release partner principal to the wallet after the notice window.',
            ],
            [
                'name' => 'View Assessments',
                'slug' => 'assessments.view',
                'description' => 'View organization assessments.',
            ],
            [
                'name' => 'Create Assessments',
                'slug' => 'assessments.create',
                'description' => 'Record organization assessments.',
            ],
            [
                'name' => 'Update Assessments',
                'slug' => 'assessments.update',
                'description' => 'Update organization assessments.',
            ],
            [
                'name' => 'Record stock audits',
                'slug' => 'stock.audit',
                'description' => 'Record physical stock counts (audits) for a store the user does not work in.',
            ],
            [
                'name' => 'Manage Store Credit',
                'slug' => 'stores.credit.manage',
                'description' => 'Approve, reject, dispatch and cancel store credit offers.',
            ],
            [
                'name' => 'View Store Credit',
                'slug' => 'stores.credit.view',
                'description' => 'View store credit offers, repayments and debts across stores.',
            ],
            [
                'name' => 'Manage Rewards',
                'slug' => 'rewards.manage',
                'description' => 'Retry failed customer reward deliveries and review rewards.',
            ],
            [
                'name' => 'View Rewards',
                'slug' => 'rewards.view',
                'description' => 'View customer rewards, their delivery status and history.',
            ],
            [
                'name' => 'Manage reward tiers',
                'slug' => 'rewards.settings',
                'description' => 'Change the customer reward tiers (super-admin only by default).',
            ],
            [
                'name' => 'View Assigned Funds',
                'slug' => 'stores.funds.view',
                'description' => 'View assigned-fund records and store fund requests within authorized scope.',
            ],
            [
                'name' => 'Review Store Fund Requests',
                'slug' => 'stores.funds.review',
                'description' => 'View, approve and reject store-initiated fund requests without dispatch authority.',
            ],
            [
                'name' => 'Manage Assigned Funds',
                'slug' => 'stores.funds.manage',
                'description' => 'Create, approve, reject and dispatch assigned funds.',
            ],

            /*
             * Quality Control
             */
            [
                'name' => 'View Quality Control',
                'slug' => 'quality-control.view',
                'description' => 'View quality-control records.',
            ],
            [
                'name' => 'Inspect Quality',
                'slug' => 'quality-control.inspect',
                'description' => 'Perform quality-control inspections.',
            ],
            [
                'name' => 'Approve Quality',
                'slug' => 'quality-control.approve',
                'description' => 'Approve quality-control results.',
            ],

            /*
             * Deliveries
             */
            [
                'name' => 'View Deliveries',
                'slug' => 'deliveries.view',
                'description' => 'View delivery records.',
            ],
            [
                'name' => 'Create Deliveries',
                'slug' => 'deliveries.create',
                'description' => 'Create delivery records.',
            ],
            [
                'name' => 'Confirm Deliveries',
                'slug' => 'deliveries.confirm',
                'description' => 'Confirm completed deliveries.',
            ],
            [
                'name' => 'Review Offline Delivery Payments',
                'slug' => 'deliveries.review_offline_payment',
                'description' => 'Confirm or reject customer claims that a delivery balance was already paid offline.',
            ],

            /*
             * Payments
             */
            [
                'name' => 'View Payments',
                'slug' => 'payments.view',
                'description' => 'View payment records.',
            ],
            [
                'name' => 'Create Payments',
                'slug' => 'payments.create',
                'description' => 'Record payments.',
            ],
            [
                'name' => 'Update Payments',
                'slug' => 'payments.update',
                'description' => 'Update permitted payment records.',
            ],
            [
                'name' => 'Reverse Payments',
                'slug' => 'payments.reverse',
                'description' => 'Reverse or void permitted payment records.',
            ],

            /*
             * Follow-ups
             */
            [
                'name' => 'View Follow-ups',
                'slug' => 'follow-ups.view',
                'description' => 'View organization follow-up records.',
            ],
            [
                'name' => 'Create Follow-ups',
                'slug' => 'follow-ups.create',
                'description' => 'Create organization follow-up records.',
            ],
            [
                'name' => 'Update Follow-ups',
                'slug' => 'follow-ups.update',
                'description' => 'Update organization follow-up records.',
            ],

            /*
             * Leads
             */
            [
                'name' => 'View Leads',
                'slug' => 'leads.view',
                'description' => 'View prospective customer enquiries.',
            ],
            [
                'name' => 'Create Leads',
                'slug' => 'leads.create',
                'description' => 'Create prospective customer enquiries.',
            ],
            [
                'name' => 'Update Leads',
                'slug' => 'leads.update',
                'description' => 'Update prospective customer enquiries.',
            ],
            [
                'name' => 'Assign Leads',
                'slug' => 'leads.assign',
                'description' => 'Assign prospective customer enquiries to staff.',
            ],
            [
                'name' => 'Convert Leads',
                'slug' => 'leads.convert',
                'description' => 'Convert qualified leads into organization records.',
            ],

            [
                'name' => 'Manage Earnings Weights',
                'slug' => 'earnings.weights.manage',
                'description' => 'Create and update staff earnings activity weights with an audit reason.',
            ],
            [
                'name' => 'Assign Earnings Contributions',
                'slug' => 'earnings.contributions.assign',
                'description' => 'Manually assign missing staff contributions to a pending earnings pool with a reason.',
            ],
            [
                'name' => 'Finalize Earnings Pools',
                'slug' => 'earnings.pools.finalize',
                'description' => 'Review and finalize order earnings pools into immutable staff allocations.',
            ],
            [
                'name' => 'Create Earnings Adjustments',
                'slug' => 'earnings.adjustments.create',
                'description' => 'Record audited adjustments and reversals on staff wallet entries with a reason.',
            ],
            [
                'name' => 'View Earnings Pools',
                'slug' => 'earnings.pools.view',
                'description' => 'View order earnings pools, contributions, allocation previews and finalized allocations.',
            ],
            [
                'name' => 'View Staff Wallets',
                'slug' => 'earnings.wallets.view',
                'description' => 'View staff wallet balances and ledger entries.',
            ],
            [
                'name' => 'Manage Withdrawal Requests',
                'slug' => 'earnings.withdrawals.manage',
                'description' => 'Approve, reject and record payment of staff withdrawal requests.',
            ],

            /*
             * Product Specifications
             */
            [
                'name' => 'View Product Specifications',
                'slug' => 'specifications.view',
                'description' => 'View organization product specifications.',
            ],
            [
                'name' => 'Create Product Specifications',
                'slug' => 'specifications.create',
                'description' => 'Create product specifications for organizations.',
            ],
            [
                'name' => 'Update Product Specifications',
                'slug' => 'specifications.update',
                'description' => 'Update organization product specifications.',
            ],
        ];

        /*
         * Create or update permissions first.
         *
         * The permission definitions above are the source of truth.
         * updateOrCreate keeps this seeder idempotent.
         */
        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['slug' => $permission['slug']],
                [
                    'name' => $permission['name'],
                    'description' => $permission['description'],
                ]
            );
        }

        $roles = [
            /*
             * Super Admin
             *
             * Receives every permission defined above.
             */
            [
                'name' => 'Super Admin',
                'slug' => 'super-admin',
                'description' => 'Full system administration access.',
                'permissions' => array_column($permissions, 'slug'),
            ],

            /*
             * Administrator
             *
             * General operational administration.
             * Staff-account administration remains Super Admin controlled
             * in this first version.
             */
            [
                'name' => 'Administrator',
                'slug' => 'admin',
                'description' => 'General operational administration.',
                'permissions' => [
                    'assessments.view',
                    'assessments.create',
                    'assessments.update',
                    'earnings.pools.view',
                    'earnings.wallets.view',
                    'organizations.view',
                    'organizations.create',
                    'organizations.update',
                    'organizations.export',

                    'contacts.view',
                    'contacts.create',
                    'contacts.update',
                    'contacts.update-notes',
                    'contacts.activate',
                    'contacts.deactivate',
                    'contacts.delete',

                    'contact-notes.view',
                    'contact-notes.create',
                    'contact-notes.update',
                    'contact-notes.delete',

                    'requirements.view',
                    'requirements.create',
                    'requirements.update',

                    'quotations.view',
                    'quotations.create',
                    'quotations.update',
                    'quotations.send',
                    'quotations.cancel',

                    'orders.view',
                    'orders.create',
                    'orders.update',
                    'orders.approve',
                    'orders.assign',

                    'suppliers.view',
                    'suppliers.create',
                    'suppliers.update',

                    'procurement.view',
                    'procurement.manage',

                    'production.view',
                    'production.manage',

                    'measurements.eligibility.manage',
                    'measurements.links.manage',
                    'measurements.review',

                    'stores.manage',
                    'stores.remittances.review',
                    'stores.reserve.confirm',
                    'stores.pools.finalize',
                    'arbitrage.partners.manage',
                    'arbitrage.deposits.confirm',
                    'arbitrage.view',
                    'arbitrage.kyc.review',
                    'stores.reserve.spend',
                    'stock.audit',
                    'stores.funds.view',
                    'stores.funds.manage',
                    'stores.credit.manage',
                    'rewards.manage',
                    'rewards.view',
                    'stores.credit.view',

                    'quality-control.view',

                    'deliveries.view',
                    'deliveries.create',
                    'deliveries.confirm',

                    'payments.view',
                    'earnings.withdrawals.manage',

                    'follow-ups.view',
                    'follow-ups.create',
                    'follow-ups.update',

                    'specifications.view',
                    'specifications.create',
                    'specifications.update',

                    'leads.view',
                    'leads.create',
                    'leads.update',
                    'leads.assign',
                    'leads.convert',
                ],
            ],

            /*
             * Sales
             */
            [
                'name' => 'Sales',
                'slug' => 'sales',
                'description' => 'Manages organizations, contacts, requirements and quotations.',
                'permissions' => [
                    'assessments.view',
                    'assessments.create',
                    'assessments.update',
                    'organizations.view',
                    'organizations.create',
                    'organizations.update',
                    'organizations.export',

                    'contacts.view',
                    'contacts.create',
                    'contacts.update',
                    'contacts.update-notes',

                    'contact-notes.view',
                    'contact-notes.create',
                    'contact-notes.update',

                    'requirements.view',
                    'requirements.create',
                    'requirements.update',

                    'quotations.view',
                    'quotations.create',
                    'quotations.update',
                    'quotations.send',
                    'quotations.cancel',

                    'orders.view',
                    'orders.create',

                    'follow-ups.view',
                    'follow-ups.create',
                    'follow-ups.update',

                    'specifications.view',
                    'specifications.create',
                    'specifications.update',

                    'leads.view',
                    'leads.create',
                    'leads.update',
                    'leads.convert',
                ],
            ],

            /*
             * Procurement
             */
            [
                'name' => 'Procurement',
                'slug' => 'procurement',
                'description' => 'Manages suppliers and procurement activities.',
                'permissions' => [
                    'assessments.view',
                    'organizations.view',
                    'contacts.view',
                    'contact-notes.view',
                    'contact-notes.create',
                    'contact-notes.update',
                    'orders.view',

                    'suppliers.view',
                    'suppliers.create',
                    'suppliers.update',

                    'procurement.view',
                    'procurement.manage',

                    'specifications.view',
                ],
            ],

            /*
             * Production
             */
            [
                'name' => 'Production',
                'slug' => 'production',
                'description' => 'Manages production activities.',
                'permissions' => [
                    'assessments.view',
                    'organizations.view',
                    'contacts.view',
                    'contact-notes.view',
                    'contact-notes.create',
                    'contact-notes.update',
                    'orders.view',

                    'production.view',
                    'production.manage',
                    'measurements.links.manage',
                    'measurements.review',

                    'specifications.view',
                ],
            ],

            /*
             * Quality Control
             */
            [
                'name' => 'Quality Control',
                'slug' => 'quality-control',
                'description' => 'Performs and approves quality-control activities.',
                'permissions' => [
                    'assessments.view',
                    'organizations.view',
                    'contacts.view',
                    'contact-notes.view',
                    'contact-notes.create',
                    'contact-notes.update',
                    'orders.view',
                    'production.view',

                    'quality-control.view',
                    'quality-control.inspect',
                    'quality-control.approve',

                    'specifications.view',
                ],
            ],

            /*
             * Finance
             */
            [
                'name' => 'Finance',
                'slug' => 'finance',
                'description' => 'Manages financial and payment records.',
                'permissions' => [
                    'assessments.view',
                    'organizations.view',
                    'contacts.view',
                    'contact-notes.view',
                    'contact-notes.create',
                    'contact-notes.update',
                    'orders.view',

                    'payments.view',
                    'payments.create',
                    'payments.update',
                    'payments.reverse',
                    'earnings.pools.view',
                    'earnings.wallets.view',
                    'earnings.withdrawals.manage',
                    'earnings.contributions.assign',
                    'earnings.pools.finalize',
                    'earnings.adjustments.create',
                    'stores.remittances.review',
                    'stores.reserve.confirm',
                    'stores.pools.finalize',
                    'arbitrage.deposits.confirm',
                    'arbitrage.kyc.review',
                    'arbitrage.pools.finalize',
                    'arbitrage.view',
                    'arbitrage.principal.release',
                    'stores.reserve.spend',
                    'stock.audit',
                    'stores.funds.view',
                    'stores.funds.review',
                    'stores.credit.view',
                    'rewards.manage',
                    'rewards.view',

                    'specifications.view',
                ],
            ],

            /*
             * Delivery
             */
            [
                'name' => 'Store Staff',
                'slug' => 'store-staff',
                'description' => 'Store coordinator or assistant. Store authority comes from the store assignment, not this role.',
                'permissions' => [],
            ],
            [
                'name' => 'Store Operations',
                'slug' => 'store-operations',
                'description' => 'Back-office management of stores, credit, funds and remittances.',
                'permissions' => [
                    'stores.manage',
                    'stores.credit.manage',
                    'stores.credit.view',
                    'stores.funds.manage',
                    'stores.funds.view',
                    'stores.funds.review',
                    'stores.remittances.review',
                ],
            ],
            [
                'name' => 'Stock Auditor',
                'slug' => 'stock-auditor',
                'description' => 'Independent stock counts for stores.',
                'permissions' => [
                    'stock.audit',
                ],
            ],
            [
                'name' => 'Arbitrage Partner',
                'slug' => 'arbitrage-partner',
                'description' => 'Invests with the company and earns a weekly profit share. Access is limited to the partner area and the wallet.',
                'permissions' => [
                    'arbitrage.partner',
                ],
            ],
            [
                'name' => 'Delivery',
                'slug' => 'delivery',
                'description' => 'Manages order delivery activities.',
                'permissions' => [
                    'assessments.view',
                    'organizations.view',
                    'contacts.view',
                    'contact-notes.view',
                    'contact-notes.create',
                    'contact-notes.update',

                    'deliveries.view',
                    'deliveries.create',
                    'deliveries.confirm',
                    'deliveries.review_offline_payment',

                    'specifications.view',
                ],
            ],
        ];

        /*
         * Create or update roles and synchronize their permissions.
         *
         * sync() makes each role definition the source of truth:
         * permissions not listed for a role are removed from that role.
         */
        foreach ($roles as $roleData) {
            $role = Role::updateOrCreate(
                ['slug' => $roleData['slug']],
                [
                    'name' => $roleData['name'],
                    'description' => $roleData['description'],
                ]
            );

            $permissionIds = Permission::query()
                ->whereIn('slug', $roleData['permissions'])
                ->pluck('id');

            $role->permissions()->sync($permissionIds);
        }
    }
}