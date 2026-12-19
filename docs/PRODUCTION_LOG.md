# Oneyard Outfitters — Production Log

## CURRENT STATE

PROJECT: Oneyard Outfitters — Institutional Supply & Uniform Management System
CURRENT PHASE: Staff Earnings Wallet (post-roadmap); all earlier phases built, public website and onboarding included
CURRENT FEATURE: Earnings wallet — Steps 1-5 verified (pool, weights, contributions, allocation, finance finalization); ledger next
CURRENT STAGE: Step 5 verified and committed. Step 6 (wallet ledger, adjustments/reversals) in design.
STATUS: Last full suite 521 passed / 1835 assertions / 0 failed (2026-10-14). Branch wip/coordinator-check-offers, 2+ commits ahead of origin.
LAST COMPLETED: Step 5 finance finalization (14 tests)
CURRENT WORK: None in build
NEXT STEP: Step 6 design approval: wallet ledger from finalized allocations; adjustments/reversals; contribution void; Step 2B workflow-derived contributions; HTTP/UI entry point for finalization
BLOCKERS: None for the wallet. Meta WhatsApp template approval blocks live WhatsApp only.
KNOWN ISSUES: ORD-000006 delivered with 33,280 outstanding (reconciliation pending); delivery #8 stale legacy data (repair not reported run). ~35 failed mail jobs in failed_jobs undiagnosed. Browser verification pending: procurement photo gallery, QC resubmission, public pages, email rendering. Coordinator Check hardening (tests, status filter, row lock) and merge to main not logged. Quotation pricing decision (copy-from-specification vs zero-price) open. Whitespace issues in resources/js/app.js and resources/js/quotations.js. Duplicate docs/production-log.md. PaymentFactory unusable (QuotationFactory missing). Paid-total rule duplicated in DeliveryPolicy, orders/show and FinalizeOrderEarningsPool. Security follow-ups: reset Mailtrap credentials; move GIT_TOKEN out of .env.
OPEN QUESTIONS: Withdrawals/payouts, reversals and adjustment triggers, pending vs available balance. Commission rules; registration policy.
DEFERRED SCOPE: Quotation offline payment, delivery WhatsApp channel, product catalogue, supplier/customer portals, advanced reporting, complex inventory, broad automation, commission crediting
---

# PRODUCT OVERVIEW

Oneyard Outfitters is a Laravel-based institutional supply and uniform management system.

The system manages the operational relationship between Oneyard and organizations such as:

- Schools
- Companies
- Churches
- NGOs
- Government institutions
- Other organizations requiring uniforms or branded supplies

External organizations are business records in V1. They do not become authenticated system users.

The system is intended to replace fragmented operational records across:

- WhatsApp
- Phone conversations
- Notebooks
- Spreadsheets
- Supplier contacts
- Invoices
- Files
- Manual production records

The system will centralize organization information, requirements, quotations, orders, payments, production, deliveries, and follow-ups.

Core business workflow:

Register Organization
→ Update Organization Information
→ Add Organization Contact
→ Assess Organization
→ Record Follow-up
→ Add Product Specification
→ Create Quotation
→ Create Order
→ Record Payment
→ Update Production
→ Record Delivery
→ View / Search Organization Account

---

# APPROVED ARCHITECTURE

Technology stack:

- Laravel 13
- PHP 8.4
- MySQL
- Blade
- Tailwind CSS
- jQuery
- Laravel Fortify
- Eloquent ORM
- Laravel-native authorization
- PHPUnit/Pest feature testing

Frontend direction:

- Blade + jQuery
- No additional frontend framework unless explicitly justified and approved
- Existing jQuery AJAX uses `$.ajax()`
- JavaScript remains separate from Blade where appropriate

Security foundation:

USER
→ ROLE
→ PERMISSIONS
→ POLICIES / MIDDLEWARE
→ BUSINESS PIPELINE

Authorization flow:

Route
→ Authentication
→ Permission
→ Policy
→ Controller
→ Business Logic

UI permission hiding is not considered security. Backend authorization remains mandatory.

---

# BUSINESS ARCHITECTURE

The root business entity is Organization.

An Organization may have:

- Contacts
- Assessments
- Follow-ups
- Product Specifications
- Quotations
- Orders
- Payments
- Production records
- Deliveries

Product Catalogue is explicitly deferred.

Product Specification is an organization-specific requirement record and is NOT currently a global product catalogue.

The V1 system should not be expanded into a full ERP prematurely.

---

# IMPLEMENTATION ROADMAP

Phase 1 — Foundation

- Laravel application
- Authentication
- RBAC
- Authorization

Status: COMPLETED / VERIFIED

Phase 2 — Application Operations

- Application shell/frontend
- User/staff management
- Organization management

Current phase.

Phase 3 — Organization Intelligence

- Contacts
- Assessments
- Follow-ups

Phase 4 — Requirements

- Product Specifications

Phase 5 — Commercial

- Quotations
- Orders

Phase 6 — Financial / Fulfillment

- Payments
- Production
- Deliveries

Phase 7 — Organization Account

- Consolidated organization account
- Search
- Operational visibility

---

# PRODUCTION ENTRIES

## 2026-09-19 — FOUNDATION — Laravel Application Established

**Type:** CONFIGURATION  
**Status:** COMPLETED

### Context

A new Laravel project was established for Oneyard Outfitters.

### Change

Established the Laravel application foundation.

### Technical Environment

- Laravel 13.32.0
- PHP 8.4.1
- Composer 2.8.12
- MySQL
- Database sessions
- Database queue
- Local development environment

### Architecture

The application is being developed as a Laravel monolith using:

- Blade
- Tailwind
- jQuery
- Eloquent
- Laravel-native authorization

### Validation

Laravel application and environment were inspected using Artisan.

### Result

Foundation established.

---

## 2026-09-19 — AUTHENTICATION — Fortify Authentication

**Type:** FEATURE  
**Status:** COMPLETED / VERIFIED

### Context

The system requires secure authentication for internal staff.

### Change

Laravel Fortify was installed and configured.

Public registration was disabled.

Authentication was restricted to active internal users.

Fortify features retained for V1:

- Password reset
- Profile information update
- Password update

### Security Rule

Inactive users cannot authenticate.

### Custom Authentication

Authentication verifies:

- User existence
- Active status
- Password validity

### Validation

Authentication feature tests were implemented and passed.

Verified cases included:

- Login page
- Active user login
- Inactive user rejection
- Guest dashboard protection
- Authenticated dashboard access
- Logout

### Result

Authentication was verified by automated tests.

---

## 2026-09-20 — AUTHENTICATION — Fortify Login View Resolution

**Type:** BUG / FIX  
**Status:** COMPLETED / VERIFIED

### Context

The login page initially produced a Fortify container resolution error for `LoginViewResponse`.

### Root Cause

Fortify's login view response contract was not bound for the custom Blade login page.

### Change

A `LoginViewResponse` binding using `SimpleViewResponse` was added to `FortifyServiceProvider`.

### Result

The login page resolved correctly.

Authentication tests passed.

---

## 2026-09-20 — FRONTEND — Application Shell

**Type:** FEATURE  
**Status:** COMPLETED / VERIFIED

### Change

Created the main authenticated application shell.

The shell includes:

- Sidebar navigation
- Top navigation
- Current authenticated user information
- Logout
- Flash messages
- Validation/error display
- Permission-aware navigation

### Frontend

Blade + Tailwind was used.

jQuery was installed and exposed globally for application AJAX requirements.

### Result

Authenticated users have a consistent application interface.

---

## 2026-09-20 — AUTHORIZATION — RBAC Foundation

**Type:** SECURITY / FEATURE  
**Status:** COMPLETED / VERIFIED

### Change

Implemented role-based access control.

Roles established:

- super-admin
- admin
- sales
- procurement
- production
- quality-control
- finance
- delivery

Permissions use the convention:

`resource.action`

### Core Permission Areas

- organizations
- contacts
- requirements
- quotations
- orders
- payments
- production
- quality-control
- deliveries
- follow-ups
- suppliers
- procurement
- specifications
- users

### Database Structure

Implemented:

- roles
- permissions
- role_user
- permission_role

Unique constraints prevent duplicate role and permission assignments.

### Authorization

Implemented:

- User permission checks
- Permission middleware
- Policies
- Permission-aware application navigation

### Result

RBAC was verified through automated tests.

---

## 2026-09-20 — AUTHORIZATION — Active User Middleware

**Type:** SECURITY  
**Status:** COMPLETED / VERIFIED

### Change

Implemented `EnsureUserIsActive`.

Inactive authenticated users are:

- Logged out
- Session invalidated
- CSRF token regenerated
- Redirected to login

### Result

Inactive accounts cannot continue using the application.

---

## 2026-09-20 — DATABASE — Organization Foundation

**Type:** DATABASE  
**Status:** COMPLETED / VERIFIED

### Change

Created the Organization database foundation.

Organizations contain:

- organization_code
- name
- type
- ownership
- phone
- email
- address
- city
- area
- LGA
- state
- country
- website
- notes
- active state
- timestamps
- soft deletion

Indexes were added for commonly queried organization fields.

### Organization Code Decision

Organization references use:

`ORG-000001`
`ORG-000002`
`ORG-000003`

The code is:

- Server-generated
- Sequential
- Immutable
- Not used as a security credential

The database primary key is used to generate the reference after creation.

### Result

Organization domain foundation verified by tests.

---

## 2026-09-20 — ORGANIZATION DOMAIN — Contacts

**Type:** FEATURE  
**Status:** COMPLETED / VERIFIED

### Change

Implemented the Contact domain foundation.

Contacts belong to Organizations.

Contacts support:

- Organization relationship
- Active state
- Primary contact state
- Soft deletion

### Data Integrity

Hard deletion of an Organization cascades to its contacts.

Deleting a contact does not destroy related follow-up history.

### Result

Contact domain tests passed.

---

## 2026-09-20 — ORGANIZATION INTELLIGENCE — Assessments

**Type:** FEATURE  
**Status:** COMPLETED / VERIFIED

### Change

Implemented the Assessment domain foundation.

Assessments:

- Belong to Organizations
- Record the assessing user
- Support assessment dates
- Support estimated budgets
- Default to draft
- Support soft deletion

### Data Integrity

Deleting an assessed user preserves the assessment record.

### Result

Assessment tests passed.

---

## 2026-09-20 — ORGANIZATION INTELLIGENCE — Follow-ups

**Type:** FEATURE  
**Status:** COMPLETED / VERIFIED

### Change

Implemented Follow-up domain foundation.

Follow-ups:

- Belong to Organizations
- May belong to Contacts
- Record the staff member who recorded the follow-up
- Track follow-up dates
- Default to open
- Support soft deletion

### Data Integrity

Deleting a contact preserves follow-up history.

Deleting the recording user preserves follow-up history.

Hard deletion of an Organization cascades to its follow-ups.

### Result

Follow-up tests passed.

---

## 2026-09-20 — REQUIREMENTS — Product Specification Foundation

**Type:** FEATURE  
**Status:** COMPLETED / VERIFIED

### Context

Product Specification is an organization-specific requirement record.

It is deliberately NOT a product catalogue.

### Change

Implemented:

- Product Specification model
- Database structure
- Organization relationship
- Optional contact relationship
- Creator relationship
- Specification artifacts
- Status
- Product type
- Unit price
- Specification date
- Price update date

### Authorization

Implemented specification permissions and policies.

Permissions:

- specifications.view
- specifications.create
- specifications.update

No specification delete permission was introduced.

### Validation

Implemented:

- StoreProductSpecificationRequest
- UpdateProductSpecificationRequest
- Organization ownership validation
- Contact ownership validation
- Product type validation
- Status validation
- Non-negative unit price validation

Actions were implemented for creation and update.

### Result

Product Specification tests and validation tests passed.

---

## 2026-09-21 — USER MANAGEMENT — Staff Permissions

**Type:** SECURITY / FEATURE  
**Status:** COMPLETED / VERIFIED

### Context

Super Admin must be able to create and manage internal staff.

### Change

Added:

- users.view
- users.create
- users.update
- users.activate
- users.deactivate
- users.assign-roles

Super Admin receives all seeded permissions.

Other roles do not automatically receive staff-management permissions.

### Result

Staff-management authorization verified.

---

## 2026-09-21 — USER MANAGEMENT — Staff Management

**Type:** FEATURE  
**Status:** COMPLETED / VERIFIED

### Change

Implemented operational staff management:

- Staff list
- Staff search
- Staff creation
- Staff detail
- Staff editing
- Staff activation
- Staff deactivation
- Role assignment
- Permission-aware actions

### Security

Self-deactivation is prevented.

Authorization is enforced through `UserPolicy`.

### Routes

Staff resource routes and activation/deactivation endpoints were added.

### Frontend

Dedicated Blade views were created for:

- Staff index
- Staff create
- Staff show
- Staff edit

The application shell is used consistently.

### Result

Staff Management tests passed.

---

## 2026-09-21 — SEEDING — Super Admin Account

**Type:** SECURITY / CONFIGURATION  
**Status:** COMPLETED / VERIFIED

### Change

Implemented `SuperAdminSeeder`.

The Super Admin account is configured through environment variables:

- SUPER_ADMIN_NAME
- SUPER_ADMIN_EMAIL
- SUPER_ADMIN_PASSWORD

### Security

The password is never hardcoded into the seeder.

The existing password is not overwritten when the account already exists.

The account is activated and assigned the `super-admin` role.

The seeder is idempotent.

### Database Seeder

`DatabaseSeeder` runs:

1. RbacSeeder
2. SuperAdminSeeder

### Validation

`SuperAdminSeederTest` verifies:

- Account creation
- Active state
- Password hashing
- Super Admin role assignment
- Idempotent execution
- Existing password preservation

### Result

Super Admin seeding verified.

---

## 2026-09-21 — TESTING — Test Suite Stabilization

**Type:** TEST / FIX  
**Status:** COMPLETED / VERIFIED

### Issues Found

Two stale tests initially failed after the application architecture changed.

1. ExampleTest expected `/` to return HTTP 200.
2. RbacTest expected 43 permissions after six staff-management permissions were added.

### Fixes

ExampleTest was updated to verify the application's actual root redirect to `/dashboard`.

RbacTest was updated to include the six approved user-management permissions.

### Result

Focused tests passed.

---

## 2026-09-22 — TESTING — Full Regression Suite

**Type:** TEST  
**Status:** COMPLETED / VERIFIED

### Validation

Full Laravel test suite was executed.

### Result

106 tests passed.

264 assertions passed.

0 failures.

Final verified output:

Tests: 106 passed (264 assertions)

### Coverage Areas

The verified suite includes:

- Authentication
- Authorization
- RBAC
- Staff management
- Super Admin seeding
- Organizations
- Contacts
- Assessments
- Follow-ups
- Product Specifications
- Product Specification validation

---

## 2026-09-23 — AUTHENTICATION — Browser Login Verification

**Type:** TEST  
**Status:** COMPLETED / VERIFIED

### Context

A runtime login issue was investigated after successful automated authentication tests.

### Troubleshooting

The Super Admin account and password configuration were considered as possible runtime causes.

The browser login was subsequently tested directly.

### Result

The user successfully logged into the application using the correct credentials.

Authentication is therefore verified both by:

- Automated feature tests
- Actual browser login

No authentication code changes were required as part of this troubleshooting step.

---

# CURRENT VERIFIED FOUNDATION

The following areas are currently verified:

- Laravel application foundation
- Authentication
- Active-user enforcement
- Application shell
- RBAC
- Permission middleware
- Policies
- Super Admin seeding
- Staff management
- Organization database foundation
- Contact foundation
- Assessment foundation
- Follow-up foundation
- Product Specification foundation
- Product Specification validation
- Full automated test suite
- Browser login

Current automated test result:

**106 passed — 264 assertions — 0 failures**

---

# CURRENT PRODUCTION SCOPE

## REQUIRED NOW

The next operational workflow is Organization Management.

Required:

1. Organization navigation
2. Organization list
3. Organization search
4. Organization pagination
5. Create Organization
6. Automatic organization code
7. Organization account/show page
8. Update Organization
9. Backend authorization
10. Validation
11. Feature tests
12. Browser verification

## NEXT

After Organization Management is verified:

- Contacts frontend
- Contact creation/update
- Organization contact management

## DEFERRED

- Global Product Catalogue
- Product Categories
- Global Products
- Supplier portal
- Customer portal
- Advanced inventory
- Complex manufacturing/ERP functionality
- Advanced reporting
- Broad automation
- Unapproved abstractions

---

# ENGINEERING RULES

1. Build one logical production unit at a time.
2. Do not rewrite already-verified functionality without a concrete reason.
3. Do not introduce scope that is not required for the current unit.
4. Backend authorization must protect every protected operation.
5. UI permission checks are supplementary, not security.
6. Validate data server-side.
7. Preserve historical business records.
8. Use database transactions where multiple related writes must succeed together.
9. Avoid premature abstractions.
10. Do not claim tests passed unless they were actually executed.
11. Distinguish IMPLEMENTED from VERIFIED.
12. Documentation is updated after meaningful production work is completed or verified.
13. Keep production entries concise and factual.
14. Preserve historical entries; do not rewrite history to hide previous problems.
15. Every meaningful production step must update this log.

---

# CURRENT NEXT STEP

Build the Organization Management frontend and operational flow:

Organization List/Search
→ Create Organization
→ Organization Account
→ Update Organization
→ Test
→ Browser Verify

No Contacts implementation should be started until Organization Management is verified.
## [2026-09-23] — Staff Management Authorization & Test Verification

- Normalized Staff resource route parameters from `{staff}` to `{user}` so route model binding matches `StaffController` and Staff FormRequests.
- Verified the Staff route set contains the expected index, create, store, show, edit, update, activate, and deactivate operations.
- Diagnosed and fixed the Staff creation authorization error caused by calling `UserPolicy::assignRoles()` without a target User.
- Updated Staff creation role authorization to use the `users.assign-roles` permission directly because the target staff account does not exist until after creation.
- Preserved target-aware `assignRoles` policy authorization for existing staff accounts during updates.
- Updated Staff creation role synchronization so roles are assigned only when the authenticated user has `users.assign-roles`.
- Corrected malformed Blade directive nesting for the Staff deactivate action.
- Focused Staff Management test suite completed successfully: 7 tests passed, 15 assertions.
- Full Laravel test suite completed successfully: 106 tests passed, 263 assertions, 0 failures.
- Staff backend authorization, creation, activation, deactivation, and route behavior are now passing automated verification.
- Next production stage: complete and verify the Staff Management frontend so all permitted View, Edit, Activate, and Deactivate actions are correctly displayed and functional before moving to Organization Management.







## [2026-09-23] — Staff Management Frontend Verification Baseline

### Scope
Verified the current Staff Management frontend implementation against the existing backend routes, authorization structure, and automated test suite before expanding Staff functionality.

### Frontend Files Verified
- resources/views/staff/index.blade.php
- resources/views/staff/create.blade.php
- resources/views/staff/show.blade.php
- resources/views/staff/edit.blade.php

### Verified Frontend Capabilities
- Staff index displays staff accounts.
- Add Staff button is permission-aware.
- Staff search form targets the Staff index route.
- Staff pagination is rendered when required.
- View action is permission-aware.
- Edit action is permission-aware.
- Activate action is permission-aware and shown only for inactive accounts.
- Deactivate action is permission-aware and hidden for the authenticated user's own account.
- Staff creation form contains personal information, password and role sections.
- Role assignment controls are permission-aware.
- Staff detail page displays account information, status and assigned roles.
- Staff edit page supports account information, password changes and role assignment.
- Feedback and validation messages are displayed.
- Staff forms use the normalized named routes and Laravel CSRF/method spoofing.

### Automated Verification

Focused Staff test command:

    php artisan test tests/Feature/Staff/StaffManagementTest.php

Result:

    PASS
    Tests: 7 passed (15 assertions)
    Duration: 0.79s

Full test suite command:

    php artisan test

Result:

    PASS
    Tests: 106 passed (263 assertions)
    Duration: 5.04s

### Current Status
The existing Staff implementation has a clean automated baseline with zero test failures.

Staff Management is NOT yet marked complete.

Remaining verification/build work:
- Expand Staff feature-test coverage for all resource routes.
- Verify create, show, edit and update authorization.
- Verify Staff update validation and role replacement.
- Verify password update behavior.
- Verify activate/deactivate authorization boundaries.
- Verify search behavior.
- Verify pagination behavior.
- Verify rendered permission-based action visibility.
- Verify Dashboard → Staff navigation.
- Perform the complete Super Admin browser workflow.
- Perform final Staff regression test.
- Log the final Staff completion milestone.

### Production Decision
Do NOT begin Organization Management until Staff Management passes the expanded automated and end-to-end verification process.

### Next Stage
Expand and harden Staff Management feature tests before declaring the Staff module production-complete.


## [2026-09-23] — Staff Management Expanded Feature Tests Passed

### Scope
Completed expanded automated verification of the Staff Management module, including account access, creation, viewing, editing, updating, role assignment, activation, deactivation, validation, search, pagination, authentication, route model binding and inactive-account protection.

### Test Command

    php artisan test tests/Feature/Staff/StaffManagementTest.php

### Result

    PASS

    Tests:    32 passed (79 assertions)
    Duration: 1.62s

### Verified Scenarios

#### Access & Authorization
- Authorized users with `users.view` can access Staff Management.
- Users without `users.view` are denied Staff Management.
- Authorized users with `users.create` can access the Staff creation form.
- Users without `users.create` are denied the Staff creation form.
- Authorized users can view Staff accounts.
- Users without `users.view` cannot view Staff accounts.
- Authorized users with `users.update` can access Staff edit forms.
- Users without `users.update` cannot access Staff edit forms.
- Users without `users.update` cannot update Staff accounts.
- Users without `users.activate` cannot activate Staff accounts.
- Users without `users.deactivate` cannot deactivate Staff accounts.
- Users without `users.assign-roles` cannot access role-assignment controls.

#### Staff Creation
- Authorized users can create Staff accounts.
- Unauthorized users cannot create Staff accounts.
- Required Staff creation fields are validated.
- Duplicate Staff email addresses are rejected.
- Newly created accounts are active.
- Authorized role assignment during creation is verified.

#### Staff Updates
- Authorized users can update Staff information.
- Duplicate email addresses are rejected during updates.
- Staff passwords can be changed.
- Existing passwords remain unchanged when no new password is supplied.
- Authorized users with `users.assign-roles` can replace assigned Staff roles.
- Users without `users.assign-roles` cannot modify Staff roles.

#### Account Status
- Authorized administrators can deactivate Staff accounts.
- Authorized administrators can activate Staff accounts.
- Staff members cannot deactivate their own accounts.
- Inactive authenticated users are prevented from accessing Staff Management.
- Inactive users are redirected to login according to `EnsureUserIsActive`.
- The inactive-account error is verified under the `email` session error key.
- Inactive users are logged out by the active-account middleware.

#### Staff Discovery & Navigation
- Staff search works by name.
- Staff search works by email.
- Staff pagination is verified.
- Staff route model binding is verified.
- Missing Staff accounts return `404`.
- Unauthenticated users are redirected from Staff management routes.

#### Frontend Action Rendering
- Permission-aware Staff actions are rendered on the Staff index.
- Staff action states are represented for active and inactive accounts.

### Troubleshooting Record

The inactive-user test initially expected HTTP `403`.

Actual application behavior is HTTP `302` because:

    app/Http/Middleware/EnsureUserIsActive.php

logs out inactive users, invalidates their session, regenerates the CSRF token and redirects them to the login route with:

    Your account is inactive. Please contact an administrator.

The test was corrected to verify the actual middleware contract rather than changing the working middleware.

### Current Status

Staff Management expanded automated feature coverage is PASSING.

    32 tests
    79 assertions
    0 failures

Staff Management is NOT yet marked production-complete.

### Remaining Production Verification

- Run the complete application test suite.
- Verify Dashboard → Staff navigation.
- Verify the complete Staff frontend in the browser as Super Admin.
- Verify every Staff button and route end-to-end.
- Verify create → show → edit → role change → deactivate → activate workflow.
- Verify search and clear-search behavior in the browser.
- Perform final Staff regression testing.
- Record final Staff completion milestone.

### Production Gate

Organization Management remains blocked until Staff Management completes automated regression and end-to-end frontend verification.

### Next Stage

Run the complete application test suite:

    php artisan test


## [2026-09-23] — Full Application Regression Passed After Staff Test Expansion

### Scope
Completed full application regression testing after expanding Staff Management feature coverage.

### Test Command

    php artisan test

### Result

    PASS

    Tests:    131 passed (327 assertions)
    Duration: 5.53s

    Failures: 0

### Regression Coverage

The complete test suite passed across:

- Assessment functionality
- Authentication
- Authorization
- Contact functionality
- Follow-up functionality
- Organization model behavior
- Product Specification functionality
- Product Specification validation
- Role-Based Access Control
- Staff Management
- Super Admin seeding

### Staff Management Regression Status

Staff Management now passes:

    32 Staff tests
    79 Staff assertions
    0 failures

The complete application suite also confirms that the expanded Staff Management tests did not introduce regressions into existing application functionality.

### Important Staff Verification Boundary

Automated verification is now passing.

This does NOT yet constitute final Staff production completion because browser-level verification remains outstanding.

### Remaining Staff Production Verification

The following must still be verified through the actual application interface as the Super Admin:

1. Dashboard → Staff navigation.
2. Staff index rendering.
3. Add Staff button.
4. Staff creation form.
5. Staff account creation.
6. Redirect to Staff detail page after creation.
7. Active status display.
8. Assigned role display.
9. Edit Staff navigation.
10. Staff information update.
11. Role replacement.
12. Password update workflow.
13. Deactivate Account.
14. Inactive status display.
15. Activate Account.
16. Active status restoration.
17. Back to Staff navigation.
18. Staff search.
19. Clear search.
20. Pagination.
21. Permission-aware action visibility.
22. Self-deactivation protection.
23. Correct route behavior for every Staff action.

### Current Production Status

Staff Management has:

    ✓ Backend route verification
    ✓ Authorization verification
    ✓ Validation verification
    ✓ Account creation verification
    ✓ Account update verification
    ✓ Role assignment verification
    ✓ Password update verification
    ✓ Activation verification
    ✓ Deactivation verification
    ✓ Search verification
    ✓ Pagination verification
    ✓ Route model binding verification
    ✓ Authentication verification
    ✓ Inactive-account protection verification
    ✓ Expanded Staff feature suite
    ✓ Full application regression

Remaining:

    → Super Admin browser workflow verification
    → Final Staff production completion review

### Production Gate

Organization Management remains BLOCKED.

Do not begin Organization Management until the Staff browser workflow has been completed and the final Staff production milestone has been logged.

### Next Stage

Begin Super Admin browser-level verification of the complete Staff Management workflow.

## Staff Management — Super Admin Browser Verification Passed

Date: 2026-09-23

Completed end-to-end browser verification of Staff Management for the Super Admin.

Verified workflow:

Dashboard
→ Staff
→ Staff Index
→ Add Staff
→ Create Staff Account
→ Staff Show
→ Edit Staff
→ Update Staff
→ Deactivate
→ Activate
→ Back to Staff
→ Search
→ Clear Search

Verified:
- Staff navigation works.
- Add Staff button and create form work.
- Staff creation succeeds and redirects correctly.
- Created account displays the correct active status.
- Assigned roles are displayed.
- Staff editing works.
- Staff information and roles update correctly.
- Deactivation works.
- Activation works.
- Correct action buttons appear according to account status.
- Self-deactivation is prevented.
- Staff search works.
- Search clearing works.
- Frontend routes and buttons successfully connect to the expected backend operations.

Automated verification:
- Staff Management: 32 passed, 79 assertions.
- Full application regression: 131 passed, 327 assertions.
- 0 failures.

Result:
Staff Management is verified and complete for the Super Admin.

Next production area:
Organization Management.
## Organization Management — Backend Verification Complete

### Milestone
Organization Management backend implementation has passed its focused feature test suite.

### Verified
- Organization authorization and RBAC
- Authentication requirements
- Inactive-user protection
- Organization creation authorization
- Organization creation validation
- Organization type validation
- Organization ownership validation
- Organization viewing
- Organization editing
- Organization updating
- Organization code generation
- Organization code stability during updates
- Organization activation
- Organization deactivation
- Search by organization code
- Search by organization name
- Search by organization type
- Search by city
- Search by state
- Pagination
- Pagination query-string preservation
- Route model binding
- Missing organization handling
- Soft-deleted organization exclusion

### Test Command
`php artisan test tests/Feature/Organization/OrganizationManagementTest.php`

### Result
PASS

Tests: 32 passed (74 assertions)
Duration: 1.66s

### Important Implementation Detail
Organization codes are generated server-side in the format:

`ORG-000001`

A temporary unique server-generated code is used during the initial database insert because `organization_code` is required and the final sequential code depends on the database-generated organization ID. The permanent code is assigned within the same database transaction.

### Status
Organization Management backend is verified at the focused feature-test level.

### Next Production Step
Review and validate the Organization Management Blade views and UI workflow before running the full application regression suite.

## Organization Management — Automated Regression Verification Complete

### Milestone

Organization Management backend and application integration have passed the complete automated test suite.

### Verification Scope

* Organization model behavior
* Organization relationships
* Organization authorization and RBAC
* Authentication and inactive-user protection
* Organization creation and validation
* Organization viewing
* Organization editing and updating
* Organization code generation and stability
* Organization activation and deactivation
* Organization search
* Organization pagination
* Route model binding
* Soft-delete behavior
* Contact integration
* Assessment integration
* Follow-up integration
* Product Specification integration
* Existing authentication behavior
* Existing RBAC behavior
* Existing Staff Management behavior
* Super Admin seeding

### Focused Organization Test

Command:

`php artisan test tests/Feature/Organization/OrganizationManagementTest.php`

Result:

`32 passed (74 assertions)`

### Full Regression Test

Command:

`php artisan test`

Result:

`163 passed (401 assertions)`

Duration:

`6.60s`

### Status

PASS — no automated test failures detected.

Organization Management is verified against the complete current application test suite.

### Next Production Step

Perform manual browser verification of the complete Organization Management workflow:

LOGIN
→ DASHBOARD
→ ORGANIZATIONS
→ INDEX
→ ADD ORGANIZATION
→ CREATE
→ SHOW
→ EDIT
→ UPDATE
→ DEACTIVATE
→ ACTIVATE
→ BACK
→ SEARCH
→ CLEAR

Browser verification must confirm both functional behavior and the permission-aware UI before the Organization Management milestone is considered production-complete.



## Organization Management — Index Lifecycle UI Authorization and Button Refinement

### Milestone
Organization Management index lifecycle controls were aligned with the dedicated organization lifecycle authorization policy.

### Change Implemented
Updated:

`resources/views/organizations/index.blade.php`

The organization index previously used:

- `@can('update', $organization)` for Activate
- `@can('update', $organization)` for Deactivate

These controls were changed to:

- `@can('activate', $organization)`
- `@can('deactivate', $organization)`

This ensures the index UI uses the same authorization boundary as the backend OrganizationPolicy.

### Authorization Behavior
Organization lifecycle actions require:

- `organizations.update`
- Administrator role (`admin`) or Super Admin role (`super-admin`)

Therefore:

- Administrator can see and use Activate/Deactivate.
- Super Admin can see and use Activate/Deactivate.
- Sales cannot see these lifecycle buttons, even when Sales has `organizations.update`.
- View-only users cannot see these lifecycle buttons.
- Backend policy authorization remains enforced independently of UI visibility.

### UI Refinement
The lifecycle controls were visually improved:

- Activate uses an emerald status treatment.
- Deactivate uses a red warning treatment.
- Both buttons use consistent sizing and typography.
- Icons were added for clearer action recognition.
- Focus states were added for keyboard accessibility.
- Existing active/inactive conditional display behavior was preserved.

### Validation
Command:

`php artisan optimize:clear`

Result:

Cache and compiled application state cleared successfully.

Command:

`php artisan test`

Result:

`167 passed (409 assertions)`

Duration:

`8.15s`

### Status
PASS — full automated regression completed with zero failures.

The Organization Management index lifecycle UI is now aligned with backend lifecycle authorization.

### Next Production Step
Perform browser verification of the Organization Management index specifically for:

1. Administrator:
   - Active organization shows Deactivate.
   - Inactive organization shows Activate.
   - Activate changes status to Active.
   - Deactivate changes status to Inactive.

2. Super Admin:
   - Same lifecycle controls are available.

3. Sales:
   - Organizations remain accessible according to `organizations.view`.
   - Activate and Deactivate controls are not displayed.

4. View-only staff:
   - Organizations remain accessible.
   - Activate and Deactivate controls are not displayed.

5. Confirm the refined Activate and Deactivate button presentation in the browser.


## Contact Management — Scope and Authorization Design Established

### Milestone
Contact Management has been established as a required production module before Assessment Management.

### Business Flow Decision
The operational workflow is now defined as:

Organization
→ Contact Management
→ Assessment
→ Follow-up
→ Product Specification
→ Quotation
→ Order
→ Payment
→ Production
→ Delivery
→ Organization Account / Search

Contacts are not treated as a standalone operational stage that replaces the organization. They are relationship records belonging to an organization and provide the people/context required by later operational activities, especially follow-ups.

### Contact Management Purpose
The Contact module will allow Oneyard to maintain organization contacts and identify the primary contact for future interactions.

A single organization may have multiple contacts, while the system should maintain one primary contact at a time.

Example:

Organization
├── Principal
├── Procurement Officer
├── Accounts Officer
└── Other Contacts

One contact can be designated as the organization's primary contact.

### Contact Data Separation
Contact information and internal staff observations will be treated separately.

#### Contact Master Information
Includes controlled contact information such as:
- Name
- Position / role
- Phone
- Email
- Primary-contact status
- Active status
- Other approved contact fields

#### Internal Contact Notes
Operational staff may record Oneyard's experience with the contact, including communication preferences, interaction history, and useful relationship observations.

This separation prevents ordinary operational staff from unnecessarily modifying important contact information while still allowing them to contribute institutional knowledge.

### Proposed Contact Permissions
Dedicated permissions will be established:

- `contacts.view`
- `contacts.create`
- `contacts.update`
- `contacts.update-notes`
- `contacts.delete`
- `contacts.activate`
- `contacts.deactivate`

Exact role-to-permission assignments will be established during RBAC implementation based on operational requirements.

### Destructive Authorization
Contact deletion is restricted to:

- Administrator
- Super Admin

The policy must enforce this restriction at the backend.

The Delete control must also be hidden from unauthorized users in the UI.

Contact deletion should use soft deletion so historical organizational relationship data is not unnecessarily destroyed.

### Lifecycle
Contact activation and deactivation remain separate from deletion:

ACTIVE
→ DEACTIVATE
→ INACTIVE
→ ACTIVATE

DELETE
→ SOFT DELETED

### Primary Contact Rule
The system should maintain one primary contact per organization.

When a different contact becomes primary:

Previous primary
→ `is_primary = false`

New primary
→ `is_primary = true`

### Contact Account
The planned Contact account will provide:

- Contact identity
- Organization relationship
- Contact information
- Primary status
- Active status
- Internal notes
- Permission-aware actions

### Organization Integration
The Organization account will expose its contacts and provide an entry point to:

- View contacts
- Add contacts
- Identify the primary contact

Later Follow-up records should be capable of identifying the specific contact involved in the interaction.

### Production Principle
Contact Management must be implemented without weakening existing Organization Management, Staff Management, authentication, RBAC, or tested organization relationships.

Existing Contact model, migration, and relationship tests must be inspected before implementation. Existing verified functionality should not be unnecessarily rewritten.

### Next Production Step
Inspect the existing Contact foundation:

- Contact model
- Contacts migration
- Contact tests
- Existing Contact controllers/requests/views
- Contact routes

Then finalize the implementation design before generating or modifying Laravel application files.

### Status
DESIGN/SCOPE APPROVED FOR IMPLEMENTATION.


---

## 2026-09-23 — Contact Notes Foundation Completed

### Production Stage
Contact Management → Contact Notes Foundation → Model, Migration, Relationships, Factory, Tests

### Objective
Establish historical interaction tracking for organization contacts without overwriting the existing Contact record.

### Business Requirement
Contact information and historical staff interactions are separate concerns.

The existing `contacts.notes` field remains part of the Contact master record.

A separate `contact_notes` table now records historical staff interactions:

Contact
└── Contact Notes
    ├── note
    ├── recorded_by
    ├── created_at
    ├── updated_at
    └── deleted_at

Each interaction is stored as a separate historical record rather than replacing a previous note.

### Implemented

#### ContactNote Model
Created:

`app/Models/ContactNote.php`

The model:
- Uses HasFactory.
- Uses SoftDeletes.
- Defines fillable fields:
  - contact_id
  - recorded_by
  - note
- Belongs to Contact.
- Belongs to User through `recorded_by` using the `recorder()` relationship.

#### Contact Notes Migration
Created/finalized:

`database/migrations/2026_09_23_042956_create_contact_notes_table.php`

Schema:
- id
- contact_id
- recorded_by nullable
- note
- timestamps
- softDeletes

Foreign-key behavior:
- contact_id → contacts with cascadeOnDelete()
- recorded_by → users with nullOnDelete()

This preserves the interaction record if the recording staff account is deleted while removing the staff identity association.

Indexes:
- contact_id
- recorded_by

#### Contact Relationship
Added to `Contact`:

`interactionNotes()`

This intentionally avoids naming the relationship `notes()` because `Contact` already contains a database attribute named `notes`.

#### User Relationship
Added to `User`:

`contactNotesRecorded()`

This allows the system to retrieve historical contact interactions recorded by a particular staff member.

#### Factory
Created:

`database/factories/ContactNoteFactory.php`

The factory generates:
- Contact
- User
- Interaction note

### Validation

Focused ContactNote test suite:

`Tests\Feature\ContactNoteTest`

Result:

8 tests passed
11 assertions

Validated:
- ContactNote creation.
- Contact relationship.
- Recording-user relationship.
- Contact historical interaction relationship.
- User recorded-note relationship.
- Staff deletion preserving historical note.
- Contact deletion cascading to notes.
- ContactNote soft deletion.

Combined Contact foundation regression:

`Tests\Feature\ContactTest`
`Tests\Feature\ContactNoteTest`

Result:

15 tests passed
23 assertions

No failures.

### Architectural Decision

Historical contact interaction is now modeled independently from Contact master data.

This allows authorized operational staff to record organizational experience and interaction history without requiring permission to modify sensitive Contact master information such as:
- phone
- email
- alternate phone
- WhatsApp
- position
- identity information

The Contact Notes authorization layer will therefore be designed independently from Contact master-data authorization.

### Current Status
Contact Notes foundation: COMPLETE AND TESTED

Contact application layer: NOT YET IMPLEMENTED

Contact authorization/RBAC: NEXT STAGE

### Next Production Step
Design and implement Contact Notes and Contact-specific authorization boundaries before building the Contact controller, routes, and UI.


## Milestone — Contact RBAC and Authorization Verified
Date: 2026-09-23

### Completed
- Corrected `tests/Feature/RbacTest.php` to include all existing Contact Note permissions.
- Verified RBAC seeded permission count and role assignments.
- Verified `ContactPolicy` authorization behavior.
- Confirmed Laravel resolves `ContactPolicy` for the `Contact` model through policy discovery.
- Confirmed Admin can manage Contact lifecycle and deletion.
- Confirmed Sales can view/update Contact information and current notes but cannot activate, deactivate, or delete Contacts.
- Confirmed operational roles can view Contacts without Contact management access.

### Verification
- `php artisan test --filter=RbacTest`
  - 15 tests passed
  - 116 assertions
- `php artisan test --filter=ContactAuthorizationTest`
  - 5 tests passed
  - 40 assertions

### Result
Contact RBAC and backend authorization foundation is complete and verified.

### Next Stage
Proceed to the Contact application layer: routes, controller actions, request validation, views, lifecycle actions, and organization-account integration, following the existing application architecture and authorization rules.

## Contact Notes — Application Completion

### Implemented
- Added ContactNotePolicy using the existing application RBAC permission architecture.
- Enforced `contact-notes.view`, `contact-notes.create`, `contact-notes.update`, and `contact-notes.delete`.
- Completed Contact Note application workflow:
  - Record interaction
  - View interaction history
  - Edit interaction
  - Soft-delete interaction
  - Record staff member responsible for interaction
- Contact interaction history remains separate from the Contact master `notes` field.

### Troubleshooting
- Initial ContactNote application tests returned HTTP 403 for authorized users.
- Investigation confirmed that `ContactNotePolicy` did not exist in `app/Policies`.
- The application already relied on Laravel policy discovery by model/policy naming convention.
- Added `ContactNotePolicy` following the established `ContactPolicy` authorization pattern.
- Re-ran application tests successfully.

### Verification
- `php artisan test --filter=ContactNoteApplicationTest`
  - 4 tests passed
  - 12 assertions passed
- `php artisan test --filter='Contact(Test|AuthorizationTest|NoteTest)'`
  - 20 tests passed
  - 63 assertions passed

### Status
Contact and Contact Notes foundation is implemented and verified. Ready to continue to the next production feature.

## Assessment — Application Completion

### Implemented
- Completed the Assessment business module for organization intelligence.
- Added Assessment model, migration, factory, and organization/user relationships.
- Added Assessment RBAC permissions:
  - `assessments.view`
  - `assessments.create`
  - `assessments.update`
- Added Assessment policy using the established permission architecture.
- Added Store and Update Assessment Form Requests.
- Added Assessment controller with:
  - Assessment listing and search
  - Assessment creation
  - Assessment viewing
  - Assessment editing
  - Assessment updating
- Registered six Assessment resource routes.
- Added Assessment views:
  - Index
  - Create
  - Show
  - Edit
- Integrated Assessments into the Organization account view.
- Assessment records automatically capture the staff member who conducted the assessment.
- Assessment records use soft deletion.
- Assessment deletion is intentionally not exposed because no delete permission exists in the current workflow.

### Verification
- `php artisan route:list --path=assessments`
  - 6 routes registered successfully.
- `php artisan view:cache`
  - Blade templates cached successfully.
- `php artisan test --filter=Assessment`
  - 11 tests passed
  - 14 assertions passed
  - 1.12s

### Status
Assessment application module is complete and verified.

The system can now record, view, search, and update organization assessments while enforcing the established RBAC permissions.

### Next Production Stage
Follow-ups.


## Follow-up Module — Application Milestone Completed

### Scope
The Follow-up module has been implemented and integrated as the organization's historical operational activity record.

### Completed
- Follow-up model and migration operational.
- Organization and Contact relationships operational.
- Recording staff relationship operational.
- Follow-up factory operational.
- Follow-up RBAC permissions integrated into `DatabaseSeeder`.
- Follow-up authorization verified through `FollowUpPolicy`.
- Follow-up resource routes registered:
  - `follow-ups.index`
  - `follow-ups.create`
  - `follow-ups.store`
  - `follow-ups.show`
  - `follow-ups.edit`
  - `follow-ups.update`
- Follow-up application layer operational.
- Follow-up validation enforces organization/contact consistency.
- Follow-up status lifecycle supports:
  - `open`
  - `completed`
  - `cancelled`
- Follow-up records preserve historical activity and do not overwrite organization or contact master information.
- Delete capability is intentionally excluded because Follow-ups are historical operational records.

### Verification
- `php artisan optimize:clear` completed successfully.
- Follow-up routes confirmed with `php artisan route:list --name=follow-ups`.
- `php artisan view:cache` completed successfully.
- Follow-up feature tests passed:
  - 13 tests
  - 18 assertions
- Super Admin RBAC verification passed:
  - `follow-ups.view` = true
  - `follow-ups.create` = true
  - `follow-ups.update` = true
  - `can('create', FollowUp::class)` = true

### Status
Follow-up module is working and verified.

### Next Production Stage
Continue Follow-up UI integration and operational visibility from Organization and Contact accounts, then proceed toward Product Specifications.

## Production Specification Stage — Existing Architecture Discovery

### Status
Milestone in progress. No new Production Specification implementation was created during this checkpoint.

### Purpose
Before continuing the Production Specification stage, the existing application was inspected to determine what backend structures had already been created and to prevent duplicate architecture.

### Discovery
The application already contains a Product Specification foundation:
- `ProductSpecification` model exists.
- `ProductSpecificationArtifact` model exists.
- `product_specifications` migration exists.
- `product_specification_artifacts` migration exists.
- `StoreProductSpecificationRequest` exists.
- `UpdateProductSpecificationRequest` exists.
- `ProductSpecificationPolicy` exists.
- `CreateProductSpecification` and `UpdateProductSpecification` actions exist.
- Factories exist for both specifications and specification artifacts.
- Organization has a `productSpecifications()` relationship.
- Contact has a `productSpecifications()` relationship.
- User tracks specifications created and specification artifacts uploaded.
- Organization show already loads/counts product specifications.
- Feature tests already cover Product Specification and Product Specification Artifact relationships and behavior.

### Artifact Architecture Already Present
Product artifacts are already modeled separately from the specification through:

`ProductSpecification -> artifacts -> ProductSpecificationArtifact`

Artifact records currently support:
- artifact type
- title
- description
- file path
- original filename
- MIME type
- file size
- uploader
- current-version flag
- soft deletion

### Important Finding
The Production Specification stage therefore requires completion and integration of an existing foundation, not creation of a new specification architecture from scratch.

The existing backend also shows that specification capture already includes product-specific fields such as:
- item name
- product type
- description
- unit
- unit price
- material
- material details
- design details
- size details
- branding details
- quality requirements
- special instructions
- status
- notes

### Current Gap Identified
No Product Specification controller or specification views were found in the inspected application structure. File-upload handling was also not yet found in the existing controllers/resources.

Therefore, the next implementation work should focus on completing the application layer around the existing models and migrations, including specification UI, artifact upload handling, authorization integration, organization-account integration, and appropriate verification.

### Scope Decision
Product artifacts are a required part of the Production Specification workflow and must be implemented together with the specification experience rather than treated as a later unrelated feature.

### Next
Inspect the existing Product Specification actions, factories, RBAC definitions, routes, tests, and the exact migration/request behavior before implementing the missing application layer.

## Product Specification Authorization Correction — viewAny / view Separation

### Issue Identified
- Product Specification collection-level authorization was incorrectly calling:
  - `view` with `ProductSpecification::class`
- `ProductSpecificationPolicy::view()` requires a concrete `ProductSpecification` instance.
- Laravel therefore attempted to call the policy method with only the authenticated user and raised:
  - `ArgumentCountError`
  - Too few arguments to `ProductSpecificationPolicy::view()`

### Correction
- Added `viewAny(User $user)` to `ProductSpecificationPolicy`.
- `viewAny` uses the existing `specifications.view` permission.
- Product Specification index authorization now uses:
  - `Gate::authorize('viewAny', ProductSpecification::class)`
- Organization account collection-level checks now use:
  - `@can('viewAny', App\Models\ProductSpecification::class)`
- Individual specification checks continue to use:
  - `@can('view', $specification)`
- Existing permission slugs were not changed.

### Authorization Structure
- `viewAny` — access to Product Specification collections/lists.
- `view` — access to an individual specification.
- `create` — create a specification.
- `update` — modify a specification and manage its production artifacts.

### Verification
- Correction implemented after identifying the policy argument mismatch.
- Blade and authorization verification to continue after the correction.

### Status
Product Specification authorization architecture corrected.

---

## Product Specification Artifacts — Operational Handling Started

### Scope
Production artifacts are being treated as an integral part of the Product Specification workflow.

### Existing Artifact Architecture
`ProductSpecification -> artifacts -> ProductSpecificationArtifact`

Artifact records support:
- artifact type
- title
- description
- private file path
- original filename
- MIME type
- file size
- uploader
- current-version flag
- soft deletion

### Current Operational Handling
The Product Specification account now provides an artifact workspace for:
- viewing artifact history
- identifying the current artifact version
- identifying archived versions
- uploading new artifacts
- downloading stored artifacts
- removing artifacts
- recording uploader and file metadata

### Supported Artifact Types
- design
- material
- logo
- branding
- sample
- size chart
- measurement
- reference
- other

### Supported Files
- JPG
- JPEG
- PNG
- WEBP
- PDF

Maximum upload size:
- 10 MB

### Authorization
Artifact operations use the parent Product Specification authorization:
- View/download requires `specifications.view`.
- Upload/remove requires `specifications.update`.

No separate artifact permission system is introduced at this stage because artifacts are subordinate records of a Product Specification.

### Version Handling
Uploading a new artifact of the same artifact type marks the previous current artifact of that type as non-current before creating the new current artifact.

This preserves the historical artifact record rather than overwriting it.

### Storage
Artifacts are stored on the application's private local storage and are served through an authorized download action rather than public file URLs.

### Status
Artifact handling has entered the active Product Specification production stage.

### Next
Verify the artifact upload/version/download lifecycle with minimal targeted verification, then complete Product Specification integration across Organization and Contact accounts.

## Product Specification Artifact Lifecycle Verification — Completed

- Added one focused feature test covering the complete Product Specification Artifact lifecycle.
- Verified authenticated artifact upload through the production route.
- Verified uploaded artifact metadata and private local storage.
- Verified same-type versioning: uploading a replacement marks the previous artifact as archived (`is_current = false`) while the new artifact becomes current.
- Verified artifact history is preserved rather than overwritten.
- Verified authorized artifact download succeeds through the protected download route.
- Verified artifact removal uses soft deletion.
- Verified the underlying stored file remains available after soft deletion, preserving the physical artifact independently from the database lifecycle.
- No separate artifact permission layer was introduced; artifact operations remain governed by the parent Product Specification permissions.
- Verification scope was intentionally limited to this critical lifecycle rather than broad regression testing.
- Status: Product Specification Artifact handling verified and operational.


## Product Specification Artifact Lifecycle Verification — Completed

- Completed focused verification of the Product Specification Artifact lifecycle.
- Test: `ProductSpecificationArtifactTest`
- Result: 1 test passed, 19 assertions passed.
- Verified artifact upload through the multipart request.
- Verified artifact metadata persistence.
- Verified same-type versioning: uploading a new artifact marks the previous artifact as archived (`is_current = false`) while retaining its record and file.
- Verified current artifact remains marked `is_current = true`.
- Verified authorized artifact download returns successfully.
- Verified artifact soft deletion.
- Verified deleted artifact's physical file remains preserved.
- Verified historical artifact record remains available after the current artifact is removed.
- This confirms the artifact workflow is operational at the application-test level.
- Next verification: perform one real browser upload and confirm the resulting file exists under the private storage directory.

## 2026-09-24 — Organization Intelligence Export HTTP Verification

### Completed
- Added feature coverage for the organization intelligence export workflow.
- Verified an authorized Super Admin can download organization intelligence data.
- Verified the organization account exposes the Export Intelligence Data action.
- Verified the export endpoint returns HTTP 200.
- Verified the response is delivered as a JSON attachment.
- Verified the generated export contains:
  - Organization data
  - Contacts
  - Assessments
  - Follow-ups
  - Product specifications
- Verified product specification artifact files are excluded from the export payload.

### Verification
- Test: `OrganizationIntelligenceExportTest`
- Result: 1 test passed
- Assertions: 17
- Status: Passed

### Feature Status
Organization Intelligence Export is now verified at the HTTP/application level and can be treated as a completed production feature.

### Next Checkpoint
Review the current repository status and commit the completed Organization Intelligence Export work before proceeding to the next production feature.

## 2026-09-24 — Product Specification Artifact Browser Verification

### Completed
- Performed real browser verification of Product Specification artifact upload.
- Confirmed the artifact upload interface works successfully.
- Confirmed the uploaded artifact is persisted through the production application flow.
- Confirmed the artifact is stored in the application's private storage.
- Confirmed the uploaded artifact is available through the Product Specification artifact interface.
- Confirmed the artifact workflow operates correctly outside the automated test environment.

### Verification
- Browser upload: Passed
- Private storage persistence: Passed
- Artifact display/access: Passed

### Feature Status
Product Specification Artifact handling is fully verified through both focused automated testing and real browser interaction.

### Stage Status
Product Specifications are now considered production-complete.

### Next Stage
Begin Phase 5 — Commercial Operations:
- Quotations
- Orders

## 2026-09-24 — Quotation Resource Routing Verification

### Completed
- Registered `QuotationController` as the resource controller for quotations.
- Confirmed the six required routes are registered:
  - quotations.index
  - quotations.create
  - quotations.store
  - quotations.show
  - quotations.edit
  - quotations.update
- Confirmed Blade templates compile successfully with `php artisan view:cache`.
- Confirmed `git diff --check` reports no whitespace errors.

### Status
Quotation HTTP routing foundation verified.

### Next
Build the quotation creation interface and server-side quotation item workflow.

## 2026-09-24 — Quotation Resource Routing Verification

### Completed
- Registered `QuotationController` as the resource controller for quotations.
- Confirmed the six required routes are registered:
  - quotations.index
  - quotations.create
  - quotations.store
  - quotations.show
  - quotations.edit
  - quotations.update
- Confirmed Blade templates compile successfully with `php artisan view:cache`.
- Confirmed `git diff --check` reports no whitespace errors.

### Status
Quotation HTTP routing foundation verified.

### Next
Build the quotation creation interface and server-side quotation item workflow.

## 2026-09-24 — Quotation Foundation Verification

- Corrected `QuotationController` and `QuotationItemController` to use the project's established `Gate::authorize()` authorization convention.
- Verified quotation authorization and commercial foundation with `QuotationTest`.
- Result: **6 tests passed, 26 assertions**.
- Verified behaviors:
  - authorized user can create a draft quotation
  - users without quotation creation permission are denied
  - quotation contacts must belong to the selected organization
  - product specifications must belong to the quotation organization
  - product specification values are snapshotted into quotation items
  - quotation totals are calculated server-side
  - sent quotations cannot be updated
- Status: **PASSED**
- Next checkpoint: complete quotation lifecycle/UI verification and prepare the quotation stage for commit.

## 2026-09-24 — Quotation Item Calculation Regression Correction

- Removed explicit two-decimal rounding from quotation item `line_total` calculation during item creation and update.
- Removed the dedicated rounding-specific feature test because this behavior is not required by the current quotation specification.
- Re-ran the complete `QuotationTest` feature suite.
- Result: **7 tests passed, 29 assertions**.
- Verified remaining quotation behaviors:
  - authorized users can create draft quotations
  - users without quotation creation permission are denied
  - quotation contacts must belong to the selected organization
  - product specifications must belong to the quotation organization
  - product specification values are snapshotted into quotation items
  - quotation totals are calculated server-side
  - inactive organizations cannot receive new quotations
  - sent quotations cannot be updated
- Status: **PASSED**
- Next checkpoint: complete quotation draft UI/lifecycle verification.

## 2026-09-24 — Quotation Commercial Lifecycle Checkpoint

- Completed quotation draft item workflow:
  - draft quotation items can be edited
  - draft quotation items can be removed
  - quotation totals recalculate after item changes
- Completed quotation lifecycle actions:
  - draft → sent
  - draft → cancelled
  - sent → cancelled
- Lifecycle actions are permission-gated using existing quotation permissions.
- Sent quotations remain protected from normal quotation editing.
- Added dedicated send and cancel controller actions and routes.
- Added status-aware lifecycle controls to the quotation show interface.
- Feature verification result: **12 tests passed, 52 assertions**.
- Status: **PASSED**
- Next stage: proceed from Quotations into **Orders**, using accepted quotations as the commercial handoff.


### 2026-09-25 — Quotation Creation Workflow Corrected and Verified

**Phase:** Phase 5 — Commercial Operations

**IMPLEMENTED**
- Corrected quotation creation to operate from an Organization context.
- Organization is preselected and displayed as read-only during quotation creation.
- Removed the previous organization-selection/AJAX flow from the quotation creation form.
- Existing Product Specifications for the selected Organization are displayed directly.
- Staff can select Product Specifications using checkboxes.
- Staff can enter the expected quantity for each selected specification.
- Quotation creation no longer uses Product Specification `unit_price` as the quotation price.
- Newly created quotation items start with:
  - `unit_price = 0`
  - `line_total = 0`
- Product Specification descriptive information is snapshotted into quotation items.
- Actual quotation pricing remains editable from the quotation draft after creation.
- Preserved the existing quotation item pricing and lifecycle functionality.
- Updated quotation feature tests to reflect the corrected commercial workflow.

**VERIFIED**
- `php artisan test tests/Feature/QuotationTest.php`
- Result: **12 tests passed / 64 assertions / 0 failures**
- Verified draft quotation creation with selected Product Specifications and quantities.
- Verified initial quotation item pricing is zero until commercial pricing is entered.
- Verified invalid contact/organization relationships remain rejected.
- Verified Product Specification organization ownership remains enforced.
- Verified existing quotation item update/removal and quotation lifecycle tests continue to pass.

**BUSINESS FLOW NOW VERIFIED**
Organization Account
→ Create Quotation
→ Organization fixed/read-only
→ Select saved Product Specifications
→ Enter required quantities
→ Create Draft Quotation
→ Enter quoted prices
→ Calculate quotation totals
→ Send quotation

**NEXT**
- Perform browser verification of the corrected quotation creation workflow.
- After quotation creation is fully verified in the browser, proceed to the next Commercial Operations unit.
- Orders remain paused until quotation creation is completely verified.

### 2026-09-25 — Quotation-to-Order Customer Workflow Defined
**Phase:** Phase 5 — Commercial Operations

**PLANNED WORKFLOW**
- Organization account will provide access to all quotations previously generated for that organization.
- Staff can send a quotation to one or multiple active contacts belonging to the organization.
- Each quotation recipient will have a separate recipient record with a secure access token and response/delivery history.
- Email will contain a secure link to a customer-facing quotation page on the Oneyard platform.
- Contact can review quotation details and either accept or reject it.
- Rejection will require feedback explaining why the quotation was rejected so staff can make informed adjustments.
- Accepted quotations will present payment options of 30%, 60%, or 80% of the quotation total.
- Payment amounts will be calculated server-side from the quotation total.
- Paystack will be used to collect and verify payment.
- Payment will only be recorded as successful after trusted Paystack verification/webhook processing.
- A verified initial payment will create an Order linked to the accepted Quotation and Organization.
- Orders will retain total, amount paid, and outstanding balance so partial payments remain meaningful.
- Rejected quotations will remain historical records; revisions should create a new quotation rather than overwrite the rejected quotation.

**DOMAIN FLOW**
Organization → Product Specifications → Quotation → Send to Contact(s) → Customer Review → Accept/Reject → If Accepted: 30% / 60% / 80% Payment → Paystack Verification → Order Created

**PLANNED PRODUCTION UNITS**
1. Organization quotation history.
2. Send quotation to one or multiple organization contacts.
3. Customer-facing secure quotation portal with accept/reject and rejection feedback.
4. Paystack payment selection, initialization, verification, and payment records.
5. Verified-payment-to-Order creation with quotation linkage and balance tracking.
6. Browser and end-to-end verification.

**STATUS**
- Workflow defined and approved for production sequencing.
- No implementation or verification is claimed by this entry.
- Orders remain paused until the quotation workflow is completed and verified.

## 2026-09-26 — Quotation Recipient and Public Response Workflow Verified

**Phase:** Phase 5 — Commercial Operations

### IMPLEMENTED
- Added quotation recipient records for sending quotations to selected organization contacts.
- Added secure, unique recipient access tokens.
- Added quotation invitation email delivery through the configured mail system.
- Added recipient delivery, view, and response tracking.
- Added validation preventing quotations from being sent when a selected contact has no email address.
- Added public customer-facing quotation access without staff authentication.
- Added public quotation acceptance workflow.
- Added public quotation rejection workflow with mandatory rejection feedback.
- Added protection against duplicate recipient responses.
- Added quotation status synchronization for multiple recipients:
  - quotation becomes `accepted` when all recipients accept;
  - quotation becomes `rejected` when all recipients reject;
  - quotation remains `sent` when responses are mixed or still pending.
- Added a dedicated public quotation layout that does not depend on an authenticated staff user.

### VERIFIED
Quotation feature regression suite:

```text
php artisan test tests/Feature/QuotationTest.php

20 passed (104 assertions)
0 failures
```

---

## 2026-09-26 — Quotation Draft Pricing and Authorization Corrections Verified

**Phase:** Phase 5 — Commercial Operations

### IMPLEMENTED
- Corrected quotation draft creation so Product Specification `unit_price` is not copied into the quotation's commercial price.
- New quotation items now start with `unit_price = 0` and `line_total = 0`.
- Product Specification descriptive information continues to be snapshotted into quotation items.
- Commercial quotation pricing remains independently editable after draft creation.
- Changed quotation recipient sending authorization from `quotations.update` to the dedicated `quotations.send` permission.
- Removed the obsolete direct "Send Quotation" lifecycle action from the quotation lifecycle partial; sending is performed through the selected-contact workflow.
- Updated quotation feature tests to reflect the corrected zero-price draft behavior and `quotations.send` authorization.
- Updated RBAC regression expectations to include the implemented `organizations.export` permission.

### VERIFIED

Focused quotation regression:

php artisan test tests/Feature/QuotationTest.php

20 passed (104 assertions)

Focused RBAC regression:

php artisan test tests/Feature/RbacTest.php

15 passed (117 assertions)

Full application regression:

php artisan test

206 passed (621 assertions)
Duration: 10.06s
0 failures

### CURRENT QUOTATION STATUS
- Quotation creation backend and tests are green.
- Draft commercial pricing is correctly separated from Product Specification pricing.
- Quotation recipient authorization is aligned with `quotations.send`.
- Public quotation acceptance/rejection workflow remains verified.
- Full application regression remains green.

### NEXT
- Perform browser verification of the complete quotation workflow:
  Organization Account → Create Quotation → Select Product Specifications → Enter Quantities → Create Draft → Enter Commercial Prices → Calculate Totals → Select Contacts → Send → Customer Review → Accept/Reject.
- Do not begin Orders or Paystack implementation until quotation browser verification is completed.

## 2026-09-27 — Quotation Payment Flow Direction

### IMPLEMENTED / VERIFIED CONTEXT
- Quotation recipient payment percentage selection is implemented and verified.
- Supported initial payment options are 30%, 60%, and 80%.
- The selected payment percentage and calculated payment amount are persisted on the quotation recipient.
- `amount_paid` is initialized at `0`.

### NEW BUSINESS FLOW DECISION
The quotation recipient must **not** have the quotation treated as commercially completed merely by clicking `Confirm & Continue`.

The intended flow is now:

1. Contact selects the initial payment percentage.
2. Contact clicks `Confirm & Continue`.
3. The system initializes a Paystack transaction for the selected payment amount.
4. The contact is redirected to Paystack to complete payment.
5. The system independently verifies the payment with Paystack.
6. Only after successful payment verification does the system continue the quotation-to-order workflow.
7. The quotation payment/acceptance state is recorded.
8. An Order is created from the confirmed quotation.
9. The confirmed payment is recorded against the appropriate business records.
10. Notifications are sent to:
    - the contact/customer;
    - the staff member who created the quotation;
    - the Super Admin.
11. The confirmed Order then becomes available for the Production workflow.

### SECURITY / BUSINESS RULE
Returning from Paystack must **not** by itself be treated as proof of payment. Server-side payment verification is required before the quotation can proceed to Order and Production.

### IMPLEMENTATION BOUNDARY
The Paystack integration, payment confirmation handling, Order creation, notification workflow, and Production transition have **not yet been implemented** in this milestone.

This entry records the approved workflow direction before implementation begins.


## 2026-09-27 — Paystack Payment Verification Progress

### IMPLEMENTED
- Added Paystack payment transaction persistence through `PaymentTransaction`.
- Implemented server-side Paystack transaction initialization.
- Implemented Paystack callback verification against the stored transaction reference.
- Successful Paystack responses are checked for successful gateway status and matching payment amount before acceptance.
- Failed or mismatched payments remain unaccepted.
- Recipient payment fields are persisted for the selected 30%, 60%, or 80% initial payment.
- Repeated callback handling prevents an already-paid transaction from being processed again.

### VERIFIED
- Paystack transaction initialization tests pass.
- Payment percentage validation tests pass.
- Failed Paystack payment handling passes.
- Wrong payment amount handling passes.
- Quotation recipient acceptance is still intentionally blocked until payment is independently confirmed.

### CURRENT VERIFICATION STATUS
- `tests/Feature/QuotationTest.php`: 24 passed, 2 failed, 146 assertions.
- The remaining failures are the successful payment verification and repeated callback tests.
- Test fixtures now correctly represent Paystack amounts in kobo.
- The remaining issue is the application's payment amount comparison during verification and is being investigated.
- No Order creation, business payment record, notifications, or Production transition has been implemented yet.

### NEXT STEP
- Inspect and correct the payment amount comparison.
- Re-run the quotation feature suite.
- Only after the verification suite passes, proceed to the Order/payment fulfillment stage.

## 2026-09-27 — Paystack Payment Verification VERIFIED

### VERIFIED
- `tests/Feature/QuotationTest.php` now passes completely.
- Result: **26 passed / 157 assertions / 0 failures**.
- Successful Paystack verification marks the `PaymentTransaction` as paid.
- Successful verified payment accepts the quotation recipient.
- Verified payment amount must match the stored transaction amount.
- Failed Paystack transactions remain unaccepted.
- Incorrect payment amounts remain unaccepted.
- Repeated Paystack callbacks do not process the same transaction twice.
- Payment amount comparison now avoids strict floating-point equality issues.

### FULFILLMENT GATE
Paystack initialization and server-side payment verification are now verified.

The next implementation unit is the post-payment fulfillment flow:

1. Create the business `Payment` record from the verified gateway transaction.
2. Create an `Order` from the accepted quotation.
3. Make fulfillment idempotent so repeated callbacks cannot create duplicate payments or orders.
4. Keep the entire payment-record/order transition transactional.
5. Only after successful fulfillment will notifications and Production availability be implemented.

### NOT YET IMPLEMENTED
- Business Payment model/table.
- Order model/table.
- Payment recording from verified Paystack transactions.
- Order creation from accepted quotations.
- Fulfillment transaction/idempotency.
- Customer/staff notifications.
- Production transition.

2026-09-27 — Paystack → Payment → Order Fulfillment VERIFIED

IMPLEMENTED
- Wired successful Paystack payment verification into business fulfillment.
- First successfully verified payment is sufficient to accept a quotation.
- Multi-recipient quotations can become accepted while other recipients remain pending.
- Created business Payment from the verified gateway transaction.
- Created one Order per quotation.
- Generated immutable server-based order number ORD-######.
- Snapshotted quotation items into Order Items.
- Preserved transactional fulfillment and duplicate-order protection.
- Preserved payment amount verification against the recipient's expected payment.
- Repeated fulfillment does not create duplicate Payment or Order records.

VERIFIED
- tests/Feature/QuotationTest.php: 26 passed / 164 assertions / 0 failures.
- tests/Feature/QuotationFulfillmentTest.php: 6 passed / 20 assertions / 0 failures.
- Combined regression: 32 passed / 184 assertions / 0 failures.
- Verified multi-recipient payment flow confirms that one successful payment accepts the quotation and creates the business Payment + Order while another recipient remains pending.

BUSINESS RULE
- The first successfully verified payment is sufficient to accept the quotation.
- Additional recipients do not need to respond before fulfillment begins.

NOT YET IMPLEMENTED
- Payment/order/customer notifications.
- Production workflow transition.
- Production records and production tracking.

NEXT
- Implement fulfillment notifications as the next logical milestone.



## 2026-09-27 — Payment Fulfillment Notifications VERIFIED

### IMPLEMENTED
- Added customer `PaymentConfirmed` Mailable and email view.
- Added internal `OrderCreated` Mailable and email view.
- Fulfillment now registers notifications with `DB::afterCommit()`.
- Customer notification is sent to the quotation recipient who completed the verified payment.
- Internal order notification is sent only to active staff with `orders.view`.
- Replaced per-user permission checks with an RBAC relationship query.
- Existing fulfillment idempotency prevents duplicate notifications.

### VERIFIED
- `tests/Feature/QuotationFulfillmentTest.php`: 8 passed / 28 assertions / 0 failures.
- `tests/Feature/QuotationTest.php` + `tests/Feature/QuotationFulfillmentTest.php`: 34 passed / 194 assertions / 0 failures.
- Verified customer payment confirmation notification.
- Verified authorized internal staff notification.
- Verified unauthorized and inactive staff are excluded.
- Verified repeated fulfillment does not send duplicate notifications.

### NEXT
- Continue fulfillment workflow toward production processing.


## 2026-09-27 — Queued Payment Notifications VERIFIED
### IMPLEMENTED
- Changed post-payment customer and internal order notifications from synchronous mail delivery to queued mail delivery.
- Payment and Order creation remain inside the fulfillment transaction.
- Notifications are queued through `DB::afterCommit()` only after the payment/order transaction commits.
- Customer payment confirmation is queued to the verified payment recipient.
- Internal order notifications are queued only for active staff with `orders.view`.

### VERIFIED
- `PaymentConfirmed` implements `ShouldQueue`.
- `OrderCreated` implements `ShouldQueue`.
- Fulfillment uses `Mail::queue()` rather than synchronous `Mail::send()`.
- The Paystack callback can return the quotation-page redirect without waiting for SMTP delivery.
- Existing queue infrastructure uses the database queue connection.

### DECISION
- Do not expand the notification test suite further at this stage; continue production with the existing fulfillment coverage.

### NEXT
- Begin Order Management production work.

## 2026-09-27 — Order Management Foundation and Fulfillment State CHECKPOINT

### IMPLEMENTED
- Added Order policy with `orders.view`, `orders.create`, `orders.update`, and `orders.approve` authorization rules.
- Added Order listing and Order detail controllers.
- Added Order index and show views using the existing Oneyard UI design.
- Added Order approval route and controller action for pending orders.
- Added permission-aware Orders navigation in the application sidebar.
- Added a permission-aware Orders entry on the dashboard.
- Orders are created automatically by verified quotation payment fulfillment rather than through manual Order creation.
- Order records retain immutable quotation item snapshots for fulfillment.

### VERIFIED
- `php artisan route:list --path=orders` shows:
  - `GET|HEAD orders`
  - `GET|HEAD orders/{order}`
  - `POST orders/{order}/approve`
- `php artisan view:clear` completed successfully.
- `php artisan test --filter=Order` passed: 3 tests / 17 assertions / 0 failures.
- `php artisan test tests/Feature/QuotationFulfillmentTest.php` passed: 8 tests / 30 assertions / 0 failures.
- Verified payment creates the business Payment and Order.
- Verified quotation items are snapshotted into Order items.
- Verified repeated fulfillment does not create duplicate Payment or Order.
- Verified unpaid transactions, unaccepted quotations, and payment amount mismatches cannot create fulfillment records.
- Verified customer and authorized staff fulfillment notifications remain covered.
- Verified repeated fulfillment does not send duplicate notifications.

### CURRENT BUSINESS STATE
- Orders currently begin in `pending` status after verified quotation payment.
- Authorized staff can approve a pending Order.
- The intended operational flow is:
  `pending → approved → in_production → ready → delivered`.
- Initial verified payment is recorded against the quotation/payment transaction, but full Order payment is not considered complete merely because the initial gateway transaction succeeded.
- Remaining balance collection and delivery completion still need to be implemented as part of the fulfillment workflow.

### NEXT
- Add Expected Delivery Days to quotation creation and editing.
- Display the expected delivery period on internal and customer-facing quotations.
- Snapshot the quotation delivery period into the Order when fulfillment creates the Order.
- Add expected delivery date information to the Order.
- Allow appropriately authorized staff to revise the Order delivery estimate during production while preserving the original quotation history.
- Continue into Order lifecycle and Production Management.


## 2026-09-27 — Expected Delivery Days and Quotation Email Failure Handling CHECKPOINT

### IMPLEMENTED
- Added required Expected Delivery Days to quotation creation and editing.
- Added Expected Delivery information to internal and customer-facing quotation views.
- Added `expected_delivery_days` and `expected_delivery_date` to Orders.
- Order fulfillment snapshots the quotation delivery estimate when the Order is created.
- Order expected delivery date is calculated from the Order date using calendar days.
- Added Expected Delivery information to the Order detail workflow.
- Added safe handling for quotation email SMTP transport failures.
- Failed quotation email delivery is logged and does not mark the recipient as sent.
- Failed quotation email delivery does not falsely mark the quotation as sent.
- Added regression coverage for SMTP transport failure handling.

### VERIFIED
- `php artisan test tests/Feature/QuotationTest.php` passed: 27 tests / 170 assertions / 0 failures.
- `php artisan test tests/Feature/QuotationFulfillmentTest.php` passed: 8 tests / 30 assertions / 0 failures.
- Verified quotation delivery information is available to internal and customer-facing quotation views.
- Verified Order fulfillment snapshots quotation delivery days and calculates the expected delivery date.
- Verified quotation email transport failures return a normal application error instead of exposing the Symfony exception page.
- Verified failed recipients retain a null `sent_at` value.
- Verified failed email delivery does not change a draft quotation to sent.

### CURRENT BUSINESS STATE
- Quotations carry an expected delivery period in calendar days.
- Orders snapshot the quotation delivery estimate at fulfillment.
- The Order operational delivery estimate can subsequently be revised without changing the historical quotation.
- Customer quotation email failures are handled as application errors and logged for troubleshooting.

### NEXT
- Refine the Order delivery display to show the remaining time as a badge, for example `15 days to delivery`.
- Use a warmer/urgent badge state when fewer than 5 days remain.
- Continue with authorized Order delivery-estimate updates.

## 2026-09-27 — Order Delivery Estimate Update — VERIFIED

### IMPLEMENTED
- Added `expected_delivery_days` and `expected_delivery_date` support to Orders.
- Added authorized Order edit/update flow for delivery estimates.
- Added `orders.update` policy authorization.
- Added validation requiring delivery days between 1 and 365.
- Added validation requiring a valid expected delivery date.
- Added permission-aware delivery-estimate editing UI.
- Preserved all existing Order fields and lifecycle status during estimate updates.

### VERIFIED
- Authorized staff can update an Order delivery estimate.
- Staff without `orders.update` permission are denied with HTTP 403.
- Invalid delivery-day values are rejected.
- Invalid delivery dates are rejected.
- Existing Order status, financial values, terms, and notes remain unchanged.
- Secure public Order tracking tests remain passing.
- `tests/Feature/OrderTest.php`: 17 passed / 88 assertions.
- Full regression: 238 passed / 804 assertions / 0 failures.

### STATUS
Order delivery-estimate update is implemented and regression-verified.

## 2026-09-28 — Order Coordination & Production Plan Design — DESIGN APPROVED

### DESIGN DECISIONS

The approved Order enters production when an authorized staff member assigns the Order to another active staff member who will become the Order Coordinator for that specific Order.

- Order coordination is assignment-based, not a permanent staff role.
- A staff member must be authorized to assign Orders through the appropriate Order permission.
- Once assigned, the selected staff member becomes the Order Coordinator for that Order.
- The Order Coordinator is responsible for organizing and monitoring execution of the Order.
- The Order Coordinator can create the Production Plan for the assigned Order.
- The Production Plan consists of predefined production activities selected for that particular Order.
- Production activities are selected using checkboxes from a controlled system activity list.
- Quality Control is mandatory for every production plan and cannot be removed.
- Delivery is mandatory for every production plan and cannot be removed.
- Other activities are selected according to the Order, such as Material Purchase, Material Preparation, Cutting, Sewing, Embroidery, Printing, Branding, Assembly, Finishing and Packaging.
- Production activities and Procurement Requirements are separate concepts.
- An activity such as Material Purchase may exist in the Production Plan without itself being a Procurement Requirement.
- A Procurement Requirement is created separately when a specific material or item must be sourced.
- Procurement Requirements are therefore subordinate to the operational need identified by the Order Coordinator, but are not the same thing as production activities.
- The Order Coordinator can create Procurement Requirements for materials/items required by the Production Plan.
- Procurement staff with procurement permissions can independently source against the same Procurement Requirement.
- Multiple sourcing offers can therefore exist for one Procurement Requirement.
- The Procurement Center remains a separate operational domain from Production Activities.
- The coordinator organizes the complete Order while specialized staff perform work according to their permissions.
- Procurement staff manage sourcing activities and offers.
- Production staff perform production activities.
- Quality Control staff perform required quality inspection.
- Delivery staff perform delivery operations.
- The coordinator monitors and coordinates these activities rather than becoming the sole person responsible for performing them.
- The system is designed so the Order does not depend on one person performing every operational task.

### PRODUCTION PLAN STRUCTURE

Approved Order
→ Assign Order Coordinator
→ Create Production Plan
→ Select Required Production Activities
→ Create Procurement Requirements where required
→ Coordinate Production
→ Quality Control
→ Delivery

### REQUIRED ACTIVITIES

Every Production Plan must contain:

- Quality Control
- Delivery

These activities are mandatory and cannot be deselected.

### EXAMPLE ACTIVITIES

The controlled activity list may include:

- Material Purchase
- Material Preparation
- Material Receipt
- Cutting
- Sewing
- Embroidery
- Printing
- Branding
- Assembly
- Finishing
- Packaging
- Quality Control
- Delivery

The final activity list will be implemented as controlled system data rather than allowing arbitrary activity names to be entered for every Order.

### IMPORTANT DOMAIN SEPARATION

Production Activity:
"What needs to happen to complete this Order?"

Procurement Requirement:
"What specific material/item must be sourced, and under what sourcing and financial limits?"

A Production Activity may lead to one or more Procurement Requirements, but the two records must remain separate.

### STATUS

Order Coordination and Production Plan architecture approved for implementation.

This milestone records the approved design only. Implementation and tests are not yet verified.


## 2026-09-28 — Production Coordination & Production Plan — VERIFIED

### IMPLEMENTED
- Added production coordinator assignment workflow for approved Orders.
- Added assignment history with reassignment support; previous assignments are ended rather than overwritten.
- Enforced one active coordinator assignment per Order.
- Coordinator candidates must be active staff with `production.manage`.
- `orders.assign` controls who may assign or reassign coordinators.
- First assignment of an approved Order moves it to `in_production`.
- Added data-driven Production Activities and Production Plan creation.
- Required Production Activities must always be included; current required activities are Quality Control and Delivery.
- Inactive Production Activities cannot be selected.
- Production Plans record the current coordinator.
- Duplicate Production Plans are prevented.
- Only the current Order coordinator with `production.manage` may create a Production Plan.
- Added `coordinator_id` to `production_plans` through a corrective migration after identifying the schema/model mismatch.
- Procurement remains a Production Activity while the detailed Procurement Center workflow remains a separate process.

### VERIFIED
- `tests/Feature/OrderProductionPlanTest.php`: **13 passed / 51 assertions**
- Full regression: **251 passed / 856 assertions / 0 failures**
- Production coordination and Production Plan creation are verified without regression to previously completed modules.


## 2026-09-28 — Production Coordination & Production Plan Foundation — VERIFIED

### IMPLEMENTED
- Added production coordinator assignment workflow for approved Orders.
- Added coordinator reassignment support while preserving previous assignment history.
- Previous coordinator assignments are ended rather than overwritten.
- Enforced one active coordinator assignment per Order.
- Coordinator candidates must be active staff with `production.manage`.
- `orders.assign` controls who may assign or reassign coordinators.
- First coordinator assignment moves an approved Order to `in_production`.
- Added data-driven Production Activities.
- Added Production Plan creation for the current Order coordinator.
- Quality Control and Delivery are required Production Activities.
- Inactive Production Activities cannot be selected.
- Production Plans record the coordinating staff member.
- Duplicate Production Plans are prevented.
- Procurement remains a Production Activity while the detailed Procurement Center workflow remains a separate process.
- Added production activity execution with pending → started → completed state transitions.
- Only the current Order coordinator with `production.manage` may execute Production Plan activities.
- Invalid, repeated, cross-order, and out-of-production activity execution is rejected.

### VERIFIED
- Production coordination and Production Plan creation focused tests passed.
- Production Activity execution focused tests passed: 19 passed / 87 assertions / 0 failures.
- Previous full regression passed: 251 passed / 856 assertions / 0 failures.

### CURRENT CORRECTION
- Database verification confirmed coordinator assignment records are being created correctly and active assignments retain `ended_at = null`.
- The `Order::currentAssignment()` relationship is currently being corrected so the active coordinator is resolved correctly by the Order view.
- This display/relationship correction is not yet marked as verified.

### NEXT
- Verify the corrected `currentAssignment()` relationship.
- Complete the Production Plan creation interface using a modal without changing the existing backend workflow.

## 2026-09-28 — Production Activity Completion Evidence — VERIFIED

### IMPLEMENTED
- Reused the existing `ProductionPlanActivityEvidence` model and `production_plan_activity_evidence` table.
- Completed the existing evidence migration with activity and uploader foreign keys.
- Added MySQL-safe explicit foreign-key names for the evidence table.
- Added the existing `ProductionPlanActivity::evidences()` relationship verification.
- Updated Production Activity completion to require completion evidence.
- Supported JPG, JPEG, PNG, WEBP and PDF evidence files.
- Limited evidence uploads to 10 MB.
- Stored production evidence on the private local filesystem disk.
- Recorded evidence uploader, original filename, MIME type, file size and optional note.
- Kept the existing production state transition requirement: started → completed.
- Evidence creation and activity completion occur within the same database transaction.
- Uploaded evidence is removed if the completion transaction fails.
- Existing completion tests were updated to submit and verify evidence.

### VERIFIED
- Evidence migration completed successfully.
- Production Plan focused suite passed: 19 passed / 92 assertions / 0 failures.
- Evidence persistence, metadata and private file storage are covered by the focused test suite.

### NEXT
- Production Plan execution interface:
  - Collapse Production Plan activities by default.
  - Add expand/collapse chevron control.
  - Add activity completion toggle.
  - Open completion confirmation/evidence modal before completion.
  - Allow coordinator to upload evidence and add a completion note.
  - Preserve completed activity state in the interface.
  - Restrict unmarking to Admin and Super Admin in the next execution unit.

## 2026-09-28 — Production Activity Unmark Modal Flow — IMPLEMENTED

### IMPLEMENTED
- Replaced the legacy browser `window.confirm()` unmark flow.
- Reused the existing completed-activity toggle icon as the Admin/Super Admin unmark trigger.
- Wired the completed toggle to the dedicated Production Unmark modal.
- Added AJAX submission for the unmark modal.
- Preserved the optional unmark reason/note field in the submitted request.
- Added modal Cancel and backdrop close behavior.
- Added Escape-key handling for the unmark modal.
- Restored page scrolling and focus state when the modal closes.
- Updated the activity card immediately after successful unmarking.
- Updated production progress counters after unmarking.
- Preserved existing completion evidence behavior.
- Kept the existing backend authorization and state-transition rules unchanged.

### VERIFIED
- Not yet browser-verified.
- Not yet recorded as a production regression milestone.

### NEXT
- Build the frontend assets.
- Browser-verify Admin/Super Admin unmark flow.
- Verify Coordinator cannot access the unmark action.
- Verify activity returns from Completed to In Progress without removing existing evidence.
- Verify modal closing restores scrolling and page interaction.
- Run the focused Production Plan test suite and full regression after frontend verification.
- Decide separately whether unmark reasons should be persisted as historical activity records.


## 2026-09-28 — Production Activity Unmark Modal Flow — VERIFIED

### IMPLEMENTED
- Replaced the legacy browser `window.confirm()` unmark flow.
- Reused the existing completed-activity toggle icon as the Admin/Super Admin unmark trigger.
- Wired the completed toggle to the dedicated Production Unmark modal.
- Added AJAX submission for the unmark modal.
- Preserved the optional unmark reason/note field in the submitted request.
- Added modal Cancel and backdrop close behavior.
- Added Escape-key handling for the unmark modal.
- Restored page scrolling and focus state when the modal closes.
- Updated the activity card immediately after successful unmarking.
- Updated production progress counters after unmarking.
- Preserved existing completion evidence.
- Kept the backend authorization and state-transition rules unchanged.

### VERIFIED
- Focused unmark/production-plan tests passed: 27 tests / 112 assertions / 0 failures.
- Browser verification passed.
- Admin/Super Admin can open the unmark modal from a completed activity.
- Coordinator does not receive the unmark action.
- Completed activity returns to In Progress after confirmation.
- Existing completion evidence remains preserved.
- Modal close behavior restores normal page interaction.

### DECISION
- Unmark reasons will not be converted into a separate historical activity-log system at this stage.
- Procurement is the next production unit.

### NEXT
- Begin Procurement Center foundation.
- Support both order-linked and independent procurement.
- Allow Order Coordinators to create/update procurement requirements for orders they coordinate.
- Allow Admin/Super Admin to create/update both order-linked and independent procurement.
- Support Product Specification Artifact references and new procurement-specific uploads.
- Support procurement units such as Yard, Piece, Meter, etc.
- Add maximum unit price.
- Add procurement staff offers/bids against open procurement listings.

## 2026-09-29 — Procurement Foundation & Authorization Milestone

### STATUS: IMPLEMENTED + VERIFIED

### Procurement Foundation
Implemented the initial Procurement Center domain foundation.

Procurement architecture supports two procurement sources:

1. Order-linked procurement
   - `order_id` references an existing order.
   - Production coordinators can manage procurement requirements for orders currently assigned to them.
   - Procurement requirements may reference existing Product Specification artifacts.

2. Independent procurement
   - `order_id` is nullable.
   - Used for general materials, stock, packaging, consumables, replacement materials, and other procurement needs not tied to a specific order.
   - Creation and management are restricted to Admin and Super Admin staff with `procurement.manage`.

### Procurement Tables
Implemented and migrated:

- `procurements`
- `procurement_attachments`
- `procurement_offers`

`procurements` includes:
- order linkage
- creator/updater tracking
- item name and description
- quantity
- unit
- maximum unit price
- required-by date
- offer deadline
- priority
- status
- notes
- timestamps
- soft deletes

`procurement_attachments` supports:
- existing Product Specification artifact references
- new procurement-specific uploaded file references
- uploader tracking
- original filename
- MIME type
- file size
- notes

`procurement_offers` supports:
- submitting staff member
- quantity
- unit price
- calculated total price
- offer status
- submission timestamp
- notes

### Models
Implemented:
- `Procurement`
- `ProcurementAttachment`
- `ProcurementOffer`

Relationships added between:
- Order → procurements
- User → procurementOffers
- Procurement → order
- Procurement → creator/updater
- Procurement → attachments
- Procurement → offers
- ProcurementAttachment → ProductSpecificationArtifact
- ProductSpecificationArtifact → procurementAttachments
- ProcurementOffer → submitting User

Procurement uses soft deletes.

### Authorization Boundary
Implemented `ProcurementPolicy`.

Verified rules:

- `procurement.view` controls procurement visibility.
- Admin/Super Admin with `procurement.manage` may create independent procurement.
- Coordinators cannot create independent procurement.
- Coordinators with `procurement.manage` may create procurement for their currently assigned order.
- Coordinators cannot create procurement for another/unassigned order.
- Admin/Super Admin with `procurement.manage` may update any procurement.
- Coordinators may update procurement belonging to their currently assigned order.
- Coordinators cannot update procurement belonging to another order.
- Coordinators cannot update independent procurement.

Important implementation detail:
`createForOrder()` accepts `Order` as its policy subject/context because the authorization decision occurs before the Procurement record exists.

Gate calls for this ability explicitly target `ProcurementPolicy`:

`Gate::forUser($user)->allows('createForOrder', [Procurement::class, $order])`

### Verification
Procurement focused test suite:

- 19 tests passed
- 33 assertions
- 0 failures

The suite verifies:
- order-linked procurement relationships
- independent procurement
- creator/updater tracking
- attachments
- Product Specification artifact references
- new uploaded file references
- procurement offers
- user → procurement offer relationship
- decimal/date casts
- soft deletion
- procurement view authorization
- independent procurement creation authorization
- order-linked coordinator creation authorization
- unauthorized order access
- Admin update authorization
- coordinator update authorization
- cross-order update protection
- independent procurement update protection

### Existing Regression Context
Before Procurement authorization work, the project had reached:

- 265 full-regression tests passed
- 918 assertions
- 0 failures

The Procurement model-focused suite subsequently reached 9 passed / 23 assertions, and the authorization expansion now stands at 19 passed / 33 assertions.

### Current Project Position
The Procurement domain foundation and authorization boundary are complete.

NOT YET IMPLEMENTED:
- ProcurementController
- Procurement Center routes
- Procurement create/update Form Requests
- Procurement Center listing UI
- Procurement detail/show UI
- Order-linked procurement creation workflow
- Independent procurement creation workflow
- Product Specification artifact selection/upload workflow
- Procurement HTTP feature tests
- Procurement offer/bidding workflow
- Supplier module

### Exact Restart Point
Next production unit is:

**Build the Procurement Center backend HTTP workflow.**

Start by inspecting and following the existing controller/route conventions, especially `OrderController`.

Next sequence:

1. Create `ProcurementController`.
2. Add Procurement Center routes.
3. Add create/update validation.
4. Implement order-linked procurement creation.
5. Implement independent procurement creation for Admin/Super Admin.
6. Implement attachment selection/upload handling.
7. Implement Procurement Center listing/show.
8. Add HTTP feature tests.
9. Run focused Procurement tests.
10. Run full regression.
11. Browser-verify the Procurement Center.
12. Append the next milestone to this log.

Do not begin the procurement offer/bidding workflow until the procurement requirement workflow is implemented and verified.


---

## 2026-09-29 — Procurement RBAC Correction

### Issue
A staff user assigned the Production role could still see and access the Procurement Center even after Procurement access was expected to be removed.

### Analysis
The `User::hasPermission()` implementation was verified to resolve permissions directly through the user's assigned roles.

The affected staff user had multiple roles, including:
- sales
- production
- quality-control
- finance
- delivery

The Production role was found to contain `procurement.view`, which granted Procurement visibility and access.

### Implemented
- Removed `procurement.view` from the Production role in `database/seeders/RbacSeeder.php`.
- Retained Procurement permissions for the intended administrative and dedicated Procurement roles.
- Re-ran `RbacSeeder`.
- Because the seeder synchronizes role permissions using `sync()`, the stale `production → procurement.view` relationship was removed from the database.

### Authorization Behavior
Procurement authorization continues to use:
- `ProcurementPolicy::viewAny()`
- `ProcurementPolicy::view()`
- `User::hasPermission('procurement.view')`

The Procurement navigation remains permission-aware through the application's policy authorization.

### Verified
- Production role no longer grants `procurement.view`.
- A Production-assigned staff user no longer has effective `procurement.view`.
- Procurement access is therefore denied to Production staff without another role granting the permission.
- Procurement remains available to roles that legitimately have the permission.
- Full test suite passed.

### Test Result
- 296 tests passed
- 983 assertions
- 0 failures
- Duration: 16.44s

### Status
**IMPLEMENTED + VERIFIED**

---

---

## 2026-09-29 — Procurement Center Index UI

### Implemented
- Added `resources/views/procurements/index.blade.php`.
- Added Procurement Center page structure using the existing application UI components.
- Added permission-aware Create Procurement actions.
- Added search by procurement requirement and order number.
- Added status filtering.
- Added pagination with query-string preservation.
- Added requirement, linked order, quantity, required-by date, priority, and status display.
- Added independent-procurement handling when no order is linked.
- Added permission-aware empty-state Create Procurement action.

### Route Verification
Verified Procurement routes are registered:
- `procurements.index`
- `procurements.create`
- `procurements.store`
- `procurements.show`
- `procurements.edit`
- `procurements.update`
- `orders.procurements.create`
- `orders.procurements.store`

### View Verification
- Procurement view directory contains the index view.
- `php artisan view:clear` completed successfully.
- No compiled-view cache remained after clearing.

### Status
**IMPLEMENTED + VERIFIED**

---


---

## 2026-09-29 — Procurement Center Index Completed

### Implemented
- Added Procurement Center index view at `resources/views/procurements/index.blade.php`.
- Added permission-aware Procurement navigation and Create Procurement actions.
- Added procurement requirement search.
- Added order-number search.
- Added status filtering.
- Added pagination and query-string preservation.
- Added requirement, order, quantity, required-by date, priority, and status display.
- Added independent procurement handling.

### Tested
`tests/Feature/ProcurementPolicyTest.php`

- 17 tests passed
- 46 assertions
- 0 failures

Coverage includes:
- Procurement index authorization
- Procurement navigation authorization
- Requirement-name search
- Order-number search
- Status filtering
- Independent procurement creation
- Order-linked procurement creation
- Procurement update authorization
- Order-link protection

### Browser Verification
- Procurement navigation verified.
- Procurement Center page verified.
- Search verified.
- Status filtering verified.
- Clear/filter behavior verified.
- Procurement table and actions verified.
- Permission boundary verified.

### Status
**IMPLEMENTED + TESTED + BROWSER VERIFIED**

---


## 2026-09-29 — Procurement Commission and Reference Photos Completed

### Implemented
- Added `commission_per_unit` to procurement requirements.
- Added commission validation to procurement create/update requests.
- Added commission display to procurement create/edit/show workflow.
- Added procurement reference-photo uploads with a maximum of 3 photos.
- Restricted reference photos to JPEG, JPG, PNG, and WebP.
- Limited each reference photo to 5 MB.
- Stored procurement reference photos on the private local disk using UUID filenames.
- Added secure procurement attachment delivery through the Procurement authorization policy.
- Added immediate client-side photo previews for Procurement Create.
- Added existing-photo thumbnails and new-photo previews for Procurement Edit.
- Added first reference-photo thumbnails to the Procurement Center.
- Added full reference-photo gallery to the Procurement Show page.
- Kept procurement photo JavaScript in the external Vite-managed JavaScript structure.
- Updated Procurement HTTP test fixtures to include the required commission field.

### Tested
- Procurement policy/HTTP tests passed after updating the shared procurement payload.
- Procurement model tests passed.
- Full application regression passed.
- Procurement photo upload and commission workflow verified.

### Browser Verification
- Create Procurement photo preview verified.
- Edit Procurement existing and newly selected photo previews verified.
- Three-photo limit verified.
- Procurement Center thumbnail verified.
- Procurement Show photo gallery verified.
- Protected photo access verified.
- Commission field workflow verified.

### Status
**IMPLEMENTED + TESTED + BROWSER VERIFIED**

## 2026-09-30 — RECONCILIATION — Test and Git State Verified Against Log

**Type:** DOCUMENTATION / TEST
**Status:** COMPLETED

### Verified (user-run output)
- `php artisan test`: 336 passed / 1125 assertions / 0 failures.
- Organization Intelligence Export committed in 05dafaa.

### Findings
- ProcurementOfferTest exists and passes (29 tests): Procurement Offers backend implemented but was not logged.
  Covered: submission authorization, ready-status and deadline rules, quantity/max-price limits, server-side
  total/user/status/timestamp, owner-only view/update/withdraw, admin view, 3-offer limit per staff.
- Migration add_withdrawal_reason_to_procurement_offers_table created 2026-09-30; dev DB migration state unconfirmed.
- Quotation, payment, order, production and procurement code untracked in git; HEAD 1 commit ahead of origin/main.
- Two log files exist: docs/PRODUCTION_LOG.md (tracked) and docs/production-log.md (untracked).
- docs/TROUBLESHOOTING.md modified; changes not logged.

### Open
- Offer UI, award/selection lifecycle, withdrawal-reason behaviour not yet inspected.
- Quotation/Order browser verification, Paystack webhook, queue worker, commission rules unresolved.

### Next
Checkpoint commit and push, inspect Procurement Offer implementation, design remaining offer lifecycle for approval.

## 2026-09-30 — Procurement Offer Withdrawal Reason — Progress Milestone

### Implemented
- Added `withdrawal_reason` persistence to `procurement_offers`.
- Added `WithdrawProcurementOfferRequest` validation requiring a withdrawal reason with a maximum length of 1000 characters.
- Updated `ProcurementOfferController::withdraw()` to persist both withdrawn status and the validated withdrawal reason.
- Added `withdrawal_reason` to `ProcurementOffer` mass assignment.
- Focused `ProcurementOfferTest` suite currently passes: 31 tests / 113 assertions.
- Withdrawal reason input is currently present directly inside the withdrawal forms on the Procurement and Offer detail views.

### Current UI State
- The withdrawal reason is still displayed inline beside the Withdraw action.
- This is being refined to a modal workflow so the offer cards remain compact.
- The current Blade withdrawal block was inspected and confirmed in `resources/views/procurements/show.blade.php`.

### Next Step
- Replace the inline withdrawal reason form with a modal workflow triggered by the Withdraw button.
- Apply the same modal workflow to `resources/views/procurements/offers/show.blade.php`.
- Preserve authorization, CSRF protection, validation errors, and the existing withdrawal route/controller.
- Then run Blade compilation and the Procurement Offer tests, followed by broader Procurement verification and browser verification.


---

## 2026-09-30 — Procurement Offer Withdrawal Modal Refinement VERIFIED

### Completed
Replaced the inline Procurement Offer withdrawal forms with a reusable modal-based withdrawal workflow on:

- `resources/views/procurements/show.blade.php`
- `resources/views/procurements/offers/show.blade.php`

Added dedicated JavaScript:

- `resources/js/procurements/offers.js`

Registered the module through:

- `resources/js/app.js`

### Behavior
- Withdrawal action remains permission-controlled by the existing `withdraw` policy.
- Existing `procurements.offers.withdraw` POST route preserved.
- CSRF protection preserved.
- Withdrawal reason remains required and limited to 1000 characters.
- Validation errors reopen the withdrawal modal.
- The correct offer is restored after validation failure.
- Cancel, backdrop, and Escape close the modal.
- Focus returns to the triggering button after closing.
- No AJAX/fetch introduced; existing server-side POST/redirect workflow preserved.

### Verification
- Blade/application cache compilation passed.
- `ProcurementOfferTest` passed.
- Procurement tests passed.
- Procurement policy tests passed.
- JavaScript production build passed.
- Browser verification passed.

### Status
**VERIFIED**

### Next Logical Unit
Procurement Offer Award/Selection lifecycle.

The withdrawal workflow is now considered closed. No further withdrawal UI changes should be introduced unless a later lifecycle requirement exposes a concrete defect.

## 2026-10-02 — Procurement Reference Photos Frontend Refinement — Progress Milestone

### Implemented / In Progress
- Began frontend refinement of Procurement reference photos.
- Procurement Show reference photos are being moved near the top of the page content.
- Reference Photos are designed to remain collapsed by default and expand on user interaction.
- Expanded gallery photos open through a modal viewer rather than navigating away from the procurement page.
- Procurement Center reference-photo thumbnails are being made clickable so the reference-photo modal can display the available procurement photos.
- Existing private attachment routes and authorization boundaries are preserved; no photo storage or authorization changes are being introduced.
- Procurement photo JavaScript remains in the external Vite-managed JavaScript structure.

### Current Verification State
- Initial Vite build exposed an existing extra closing brace in `resources/js/procurements/offers.js`; this was corrected.
- Blade compilation subsequently exposed nested `@json()` expressions in the new photo markup; these are being simplified by preparing photo data in the Blade PHP block before passing it to the markup.
- Final Blade compilation, production build, and browser verification are still pending.

### Status
**IMPLEMENTED + VERIFICATION IN PROGRESS**

### Next Step
- Complete Blade compilation and Vite production build.
- Browser verify Procurement Show collapsed/expanded photo gallery and modal behavior.
- Browser verify Procurement Center photo thumbnail modal behavior.
- Then close the frontend refinement milestone before continuing the Procurement Offer Award/Selection lifecycle.

### Confirmed Broader Business Workflow
The continuation of the system after successful production must include the complete downstream fulfillment and collection workflow:

**Production → Quality Control → Delivery → Balance Collection → Organization Account / Closure**

Quality Control must be treated as a distinct stage after Production, Delivery must follow successful quality verification, and the remaining customer balance must be tracked and collected as part of order completion rather than treating Delivery as the final business step.

### Future Workflow Scope
- Production execution and production status tracking.
- Quality Control inspection, approval/rejection, and required corrective workflow.
- Delivery preparation, dispatch, receipt/confirmation, and delivery records.
- Balance calculation, outstanding-balance tracking, and balance collection/payment recording.
- Final organization/order account state after fulfillment and financial closure.

These stages are part of the planned continuation and should be preserved when subsequent production work is logged.


---

## 2026-10-02 — Production → Order Coordinator Checkpoint: Current State

### Current Objective

Refine the order lifecycle so that completion of Production is followed by an explicit **Order Coordinator Check**, after which the order enters an independent **Quality Control** stage.

Target lifecycle:

```text
Order
  ↓
Order Coordinator
  ↓
Production Plan
  ↓
Production activities completed
  ↓
Order Coordinator checks completed production
  ↓
READY FOR QUALITY CONTROL
  ↓
Quality Control
  ├── FAIL → Correction → Coordinator Check → Quality Control
  └── PASS → READY FOR DELIVERY
  ↓
Delivery
  ↓
Balance Collection
  ↓
Organization Account / Closure
```

### Status

DESIGN DIRECTION RECORDED. No implementation, migration, or test is claimed by this entry.

### Open Design Points

- Order status names and transitions for Coordinator Check, Quality Control, correction, and delivery readiness are not yet defined.
- Who may perform the Coordinator Check (current order coordinator only, or Admin/Super Admin as well) is not yet decided.
- Whether Quality Control is gated by the existing quality-control role/permissions is not yet decided.

### Next

Inspect current order statuses and Production Plan completion handling, then present the design for approval.


---

## 2026-10-02 — RECOVERY — Log Re-ingested, State Reconciled

**Type:** DOCUMENTATION
**Status:** COMPLETED

### Recovered State
- Procurement offer withdrawal reason and modal implemented and browser-verified (09-30); ProcurementOfferTest 31 passed / 113 assertions.
- Procurement reference-photo frontend refinement in progress; Blade/Vite compile and browser verification pending.
- Fulfillment lifecycle direction recorded (Production → Coordinator Check → QC → Delivery → Balance Collection → Closure); no implementation.
- Procurement offer award/selection is the next procurement unit; not started.

### Log Maintenance
- Closed an unterminated code fence in the 2026-09-26 quotation entry that caused the rest of the log to render as one code block.
- Replaced the stale CURRENT STATE header (previously Phase 2 / Organization Management).

### Next
Verify photo refinement build, then inspect order/production code and present Coordinator Check → QC design for approval.


---

## 2026-10-02 — RECONCILIATION — Build, Views and Procurement Tests Verified; Code Ahead of Log

**Type:** TEST / DOCUMENTATION
**Status:** COMPLETED

### Verified (user-run output)
- npm run build: passed.
- php artisan view:cache: Blade templates cached successfully.
- php artisan test --filter=Procurement: 86 passed / 265 assertions / 0 failures.
- Secrets check: no Paystack key patterns in .env.example or config/services.php; .env not tracked; neither file shows pending changes.

### Code present but not previously logged (seen in cat/grep output; behaviour not yet reviewed)
- Order::STATUS_READY_FOR_QUALITY_CONTROL.
- ProductionPlan fields coordinator_checked_by, coordinator_checked_at, coordinator_check_notes and coordinatorCheckedBy() relation.
- Route orders.production-plan.confirm-complete -> OrderController::confirmProductionComplete; sets the order to ready_for_quality_control after checking plan activities.
- ProcurementController and ProcurementOfferController reference ProcurementOffer::STATUS_ACCEPTED (offer selection logic present).
- No Quality Control or Delivery controllers, policies or routes exist; quality-control.* and deliveries.* permissions are seeded.

### Inferred (unverified)
- Procurement test count rose from 73 (sum of last recorded class counts) to 86, suggesting offer award/selection tests were added.

### Findings
- OrderController status list (lines ~66-71) omits ready_for_quality_control.
- Migration state for coordinator_checked_* columns not yet confirmed.
- Unconfirmed whether the coordinator check counts the mandatory Quality Control and Delivery plan activities.
- Photo refinement: browser verification still pending.

### Next
Inspect confirmProductionComplete, OrderPolicy and migration state; approve and build the Quality Control stage with correction loop.


---

## 2026-10-02 — RECONCILIATION — Git, Migrations and Full Suite State

**Type:** TEST / DOCUMENTATION
**Status:** IN PROGRESS

### Verified (user-run output)
- HEAD acacf60 equals origin/main; commits 08e54af (checkpoint) and acacf60 (withdrawal reasons) are pushed.
- Uncommitted work: changes to the order/production code (OrderController, Order, ProductionPlan, OrderPolicy, ProductionActivitySeeder, routes/web.php, OrderProductionPlanTest), procurement controllers/policies/views/JS/tests, and two untracked migrations dated 2026-10-02.
- Migrations ran (batch 20): add_coordinator_check_fields_to_production_plans_table; deactivate_quality_control_and_delivery_production_activities.
- Full suite: 351 tests, 335 passed, 16 failed (1138 assertions). Procurement-filtered tests (86) passed in the earlier run, so the failures lie elsewhere. Cause not yet diagnosed.

### Code observed (not yet reviewed in detail)
- OrderController::confirmProductionComplete (Coordinator Check): policy requires status in_production, current coordinator with production.manage, plan present and all activities completed; sets order to ready_for_quality_control and records coordinator_checked_by/at/notes.
- No tests for the Coordinator Check found in OrderProductionPlanTest; no UI trigger found in orders/show.blade.php.
- Nothing sets Order::STATUS_READY or STATUS_DELIVERED; no Quality Control or Delivery controllers, policies or routes exist.
- OrderController status filter (lines ~66-71) omits ready_for_quality_control.
- orders/show.blade.php line ~316 still says Quality Control and Delivery are mandatory for every Order, which conflicts with the migration deactivating those production activities (migration contents not yet reviewed).
- confirmProductionComplete does not lock the order row or re-check order status inside its transaction.

### Next
Diagnose the 16 failures, fix, run the full suite to green; then Quality Control stage (backend and tests, then UI).

---

## 2026-10-02 — Production Plan Boundary Cleanup: VERIFIED

### Completed

Refined the Production Plan boundary so that Quality Control and Delivery are no longer treated as Production Plan activities.

### Changes

- Quality Control and Delivery remain inactive production activities.
- Removed QC and Delivery from remaining Production Plan test fixtures.
- Updated generic Production Plan tests to use the active `Sewing` activity.
- Updated production-activity unmark tests to use `Sewing`.
- Preserved explicit tests verifying that Quality Control and Delivery are excluded from Production Plans.
- Updated `orders/show.blade.php` so the Production Plan description identifies Quality Control and Delivery as separate downstream stages.

### Verification

- `php artisan test tests/Feature/OrderProductionPlanTest.php`
- **27 passed**
- **115 assertions**
- **0 failures**

### Status

**VERIFIED**

The Production Plan can now complete its own production activities without requiring Quality Control or Delivery to exist inside the Production Plan.

### Next Step

Verify the existing **Order Coordinator Check** transition that moves an order from `in_production` to `ready_for_quality_control`, including its tests and frontend entry point, before implementing the independent Quality Control stage.



---

## 2026-10-02 — Production → Order Coordinator Check: VERIFIED

### Milestone

The Production → Order Coordinator → Quality Control handoff is now implemented and verified.

### Completed

- Production activities remain separate from Quality Control and Delivery.
- Quality Control and Delivery are no longer selectable Production Plan activities.
- Completing the final production activity does not automatically move the order into Quality Control.
- Production completion now establishes an explicit handoff to the Order Coordinator.
- The Order Coordinator performs the completion check before the order proceeds to Quality Control.
- Quality Control remains an independent workflow stage.
- The Production → Order Coordinator → Quality Control boundary is now enforced in the application workflow.

### Verification Status

**IMPLEMENTED + VERIFIED**

The Production → Order Coordinator → Quality Control boundary is now established and should be preserved in subsequent Order, Quality Control, and Delivery work.

### Next Step

Proceed with the Quality Control module, beginning with its backend workflow and authorization boundaries before frontend refinement.

2026-10-03 — Quality Control Failure → Coordinator Resubmission: IMPLEMENTED

Milestone
The Quality Control failure workflow has been extended so that an Order Coordinator can resubmit a corrected order for a new Quality Control inspection directly from `orders.show`.

Completed

* When an order has a completed failed Quality Control inspection and has returned to Production for correction, the order coordinator can see a Send Corrected Order to Quality Control action on `orders.show`.
* The action is only available after the correction Production activities have been completed.
* The action is protected by the `resubmitCorrectionToQualityControl` authorization policy.
* Only the assigned Order Coordinator or authorized admin/super-admin can perform the resubmission.
* Clicking the action opens a confirmation modal.
* The modal requires the coordinator to confirm that the issues identified during the previous Quality Control inspection have been corrected.
* The modal collects a short coordinator note explaining or confirming the completed correction.
* The server validates both the confirmation and coordinator note.
* The server verifies that a previous failed Quality Control inspection exists.
* The server verifies that the Production Plan exists and all Production activities are completed.
* The order is moved from `IN_PRODUCTION` to `READY_FOR_QUALITY_CONTROL`.
* The coordinator check information is recorded on the Production Plan.
* The previous failed Quality Control inspection remains part of the inspection history.
* The order can therefore enter a new Quality Control inspection rather than modifying the previous inspection.

Workflow

```text
Quality Control
      ↓
FAILED
      ↓
CORRECTION_REQUIRED
      ↓
Production Correction
      ↓
All Correction Activities Completed
      ↓
Order Coordinator sees:
"Send Corrected Order to Quality Control"
      ↓
Confirmation Modal
      ↓
Coordinator confirms correction + enters note
      ↓
Server Authorization + Validation
      ↓
READY_FOR_QUALITY_CONTROL
      ↓
New Quality Control Inspection
```

Frontend

* Added correction-resubmission panel to `resources/views/orders/show.blade.php`.
* Added confirmation modal.
* Added correction confirmation checkbox.
* Added coordinator note field.
* Added jQuery modal open/close behavior.
* Modal supports close, cancel, and backdrop-click dismissal.
* Existing Quality Control history remains visible independently of the new submission.

Backend

* Added `OrderPolicy::resubmitCorrectionToQualityControl()`.
* Added `OrderController::resubmitCorrectionToQualityControl()`.
* Added the correction-resubmission route: `orders.production.correction.resubmit-quality-control`.
* Server-side checks prevent incomplete Production work from being sent to Quality Control.
* Server-side authorization remains mandatory regardless of frontend visibility.

Verification Status

IMPLEMENTED — pending final local test/build/browser verification.

Next Step

Run the focused Quality Control, Order, and Production Plan regression tests, build the frontend, then browser-verify the complete workflow before marking this milestone VERIFIED:

QC Failure → Production Correction → Coordinator Resubmission → New QC Inspection



---

## 2026-10-03 — Quality Control Correction Cycle: Production Activity State Preserved — DESIGN APPROVED

### Decision

The Quality Control correction cycle is confirmed as an **Order-level correction workflow**, not a restart of the Production Plan.

Existing Production Plan activity status, timestamps, and evidence must remain unchanged after a QC failure and return to Production.

### Confirmed Workflow

**Production completed → Coordinator Check → Quality Control → QC Failure → Production Correction → Coordinator Confirmation → Quality Control**

When QC fails an Order:

- The Order moves to `correction_required`.
- Returning the Order to Production moves it to `in_production` without resetting Production Plan activities.
- Existing Production activity history remains intact.
- The Order Coordinator confirms that the QC-required corrections have been completed using the resubmission confirmation and note.
- Resubmission moves the Order to `ready_for_quality_control` for a new QC inspection.
- The original failed QC inspection remains preserved in inspection history.

### Explicit Constraint

The existing Production activity state machine (`pending → started → completed`) is **not** reused to represent QC correction work.

The initial Production completion requirement remains unchanged.

### Next Implementation

Update the Order correction controller and Blade wording to preserve Production activity state, remove the incorrect requirement to complete all Production activities again, then add focused regression tests before browser verification.


---

## 2026-10-03 — Quality Control Correction Cycle: Backend Regression Verified

### Status

**VERIFIED**

### Validation

Focused Quality Control feature tests were executed:

```text
php artisan test tests/Feature/QualityControlTest.php

Tests:    9 passed (53 assertions)
Duration: 1.51s
```

### Verified Workflow

The focused suite verifies:

* Quality Control queue authorization.
* Quality Control inspection start.
* Failed quantity validation.
* Passing QC moves the Order to `ready`.
* Failed QC moves the Order into the correction workflow.
* Returning a failed Order to Production preserves existing Production activity state.
* Coordinator resubmission moves the corrected Order to `ready_for_quality_control`.
* Production activity status and timestamps remain unchanged during the correction cycle.
* A new Quality Control attempt can be started after correction and coordinator handoff.

### State Integrity

The Production Plan activity state machine remains:

`pending → started → completed`

Quality Control correction does not reset or reuse Production activity state.

The failed Quality Control inspection remains preserved as historical inspection data.

### Full Suite Status

The focused Quality Control suite is green.

The overall project test suite is not yet green. Previously recorded full-suite failures remain unresolved and must be investigated before commit.

### Next Step

Browser verification of the Order Coordinator correction cycle:

`QC Failure → Return to Production → Correction → Resubmit for QC → New QC Inspection`


---

## 2026-10-03 — Delivery Workflow: Initial Implementation & RBAC Test Correction Attempt

### Milestone

The first Delivery workflow has been introduced following successful Quality Control completion.

### Workflow Designed

The intended Order lifecycle is now:

**Production → Order Coordinator Check → Quality Control → Delivery → Delivered**

When Quality Control passes an Order:

- Order status becomes `ready`.
- An authorized user with `deliveries.create` can use **Proceed to Delivery**.
- A Delivery record is created with `pending` status.
- The Order remains `ready` while Delivery is in progress.
- An authorized user with `deliveries.confirm` can confirm the Delivery.
- Confirming the Delivery changes the Order status to `delivered`.

### Delivery Module Scope

Initial Delivery production unit includes:

- Delivery model.
- Delivery migration.
- Delivery policy.
- Delivery controller.
- Delivery index view.
- Delivery show view.
- Delivery routes.
- Order → Delivery handoff from the Order show page.
- Delivery confirmation workflow.

The implementation intentionally does not introduce a new Order status such as `ready_for_delivery`. The existing `ready` status represents an Order that has passed Quality Control and is ready to enter Delivery.

### Authorization Boundary

The Delivery handoff is intended to use the Order policy through:

`OrderPolicy::proceedToDelivery()`

with the required permission:

`deliveries.create`

Delivery confirmation uses:

`DeliveryPolicy::confirm()`

with the required permission:

`deliveries.confirm`

This keeps Delivery authorization separate from Production and Quality Control permissions.

### Test Status

The initial `DeliveryTest` suite currently contains four tests:

- Delivery staff can move a ready Order into Delivery.
- A user without `deliveries.create` cannot start Delivery.
- Delivery cannot be started before Quality Control passes.
- Delivery can be confirmed and the Order becomes delivered.

The first test execution did not reach any application assertions because the test helper incorrectly referenced the Spatie Permission package:

`Spatie\Permission\Models\Role`

The project actually uses its own:

`App\Models\Role`

### Correction Attempt

A patch was attempted to replace the Spatie Role implementation with the project's existing Role/permission factory pattern used by `QualityControlTest`.

The patch stopped before making changes because the expected `userWithPermissions()` helper structure was not found in `DeliveryTest.php`.

**Result:** No project changes from that correction attempt are being considered implemented or verified.

### Current Status

**Delivery workflow: IMPLEMENTED — focused tests NOT YET VERIFIED**

**RBAC test correction: ATTEMPTED — NOT APPLIED**

The next step is to inspect the current `DeliveryTest.php` structure and patch its RBAC setup using the verified `App\Models\Role` pattern already used by `QualityControlTest`.

### Validation

Last Delivery test execution:

`php artisan test tests/Feature/DeliveryTest.php`

Result:

**4 failed, 0 assertions**

Failure cause:

`Class "Spatie\Permission\Models\Role" not found`

No full-suite run has been performed for this Delivery milestone.



---

## 2026-10-03 — Delivery Workflow: Focused Regression Verified

### Milestone

The first Delivery workflow has been implemented and its focused feature tests are now green.

### Verified Lifecycle

The current fulfillment boundary is:

**Production → Order Coordinator Check → Quality Control → Delivery → Delivered**

After Quality Control passes:

- Order status is `ready`.
- An authorized user with `deliveries.create` can move the Order into Delivery.
- A pending Delivery record is created.
- The Order remains `ready` while Delivery is pending.
- An authorized user with `deliveries.confirm` can confirm the Delivery.
- Confirming the Delivery changes the Order status to `delivered`.

### Authorization

The Order-to-Delivery handoff uses:

`OrderPolicy::proceedToDelivery()`

Required permission:

`deliveries.create`

Delivery confirmation uses:

`DeliveryPolicy::confirm()`

Required permission:

`deliveries.confirm`

The Delivery workflow remains separate from Production and Quality Control permissions.

### Focused Test Validation

Command:

`php artisan test tests/Feature/DeliveryTest.php`

Result:

**4 passed (12 assertions)**

Covered scenarios:

1. Delivery staff can move a ready Order into Delivery.
2. A user without `deliveries.create` cannot start Delivery.
3. Delivery cannot be started before Quality Control passes.
4. Delivery can be confirmed and the Order becomes delivered.

### Status

**DELIVERY WORKFLOW: VERIFIED**

### Full Suite

The full project test suite has not yet been rerun for this milestone.

The project-wide test status remains subject to the previously recorded failures. No commit should be made until the complete suite is green.

### Next Step

Continue with Delivery workflow review and frontend refinement, then proceed to the next fulfillment unit after the Delivery boundary is confirmed.


---

## 2026-10-03 — Delivery Contact Activation & Payment Choice Workflow: APPROVED

### Milestone

The Delivery workflow has been expanded conceptually so that the **Delivery Show** becomes the staff-facing control point for initiating customer delivery activation and balance-payment collection.

This workflow is approved for implementation but has **not yet been implemented or verified**.

### Approved Workflow

The operational lifecycle is:

```text
Production
    ↓
Order Coordinator Check
    ↓
Quality Control
    ↓
Delivery
    ↓
Customer Delivery Activation
    ↓
Payment Collection / Pay on Delivery
    ↓
Physical Delivery
    ↓
Delivered
```


---

## 2026-10-03 — Delivery Contact Activation & Payment Choice Workflow: APPROVED

### Milestone

The Delivery workflow has been expanded conceptually so that the **Delivery Show** becomes the staff-facing control point for initiating customer delivery activation and balance-payment collection.

This workflow is approved for implementation but has **not yet been implemented or verified**.

### Approved Workflow

The operational lifecycle is:

```text
Production
    ↓
Order Coordinator Check
    ↓
Quality Control
    ↓
Delivery
    ↓
Customer Delivery Activation
    ↓
Payment Collection / Pay on Delivery
    ↓
Physical Delivery
    ↓
Delivered
```

Payment and physical fulfillment remain separate states.

```text
Physical Fulfillment:
Delivery → Pending → Confirmed

Financial Fulfillment:
Payment → Pending → Paid
             ↘ Pay on Delivery
```

### Delivery Show — Contact Selection

The Delivery Show will provide an institution-contact section where staff can:

* View active contacts belonging to the Order's organization.
* Clearly identify the organization's primary contact.
* Select one or more contacts using checkboxes.
* Select the primary contact conveniently.
* Select multiple active contacts when appropriate.
* Initially notify contacts through email.
* Keep the notification design extensible for a future WhatsApp channel.

The selected contacts become the recipients of the Delivery Activation invitation.

### Delivery Payment Choice

Before sending the activation invitation, authorized staff will select the customer's available payment arrangement:

* Complete payment now
* Complete payment on delivery

This payment arrangement belongs to the Delivery workflow and must not be inferred from the Order's physical status.

### Secure Delivery Activation Link

Selected contacts will receive a notification containing a secure Delivery Activation link.

The link must:

* Be tokenized and non-guessable.
* Be tied specifically to the Delivery.
* Be associated with the intended recipient/contact.
* Have an expiration mechanism.
* Be revocable/reissuable where appropriate.
* Avoid exposing arbitrary Order or organization records.
* Provide access only to the intended Delivery activation workflow.

Each selected contact should receive their own secure invitation rather than relying on a shared predictable identifier.

### Customer Activation Page

The secure link will open a customer-facing Delivery Activation page.

The page will present the relevant Delivery information and outstanding balance, then allow the recipient to choose:

**Complete Payment Now**

The customer proceeds through the existing Paystack payment infrastructure.

Delivery must remain inactive until payment has been successfully verified.

**Complete Payment on Delivery**

The customer's choice is recorded as Pay on Delivery.

Where the Delivery rules permit Pay on Delivery, the Delivery can then be activated without requiring advance online payment.

### Delivery Confirmation Boundary

Payment completion must not automatically mean that the physical Order has been delivered.

The physical delivery confirmation remains a separate staff-controlled action.

The intended separation is:

```text
Customer chooses payment method
        ↓
Payment verified OR Pay on Delivery selected
        ↓
Delivery becomes eligible for physical fulfillment
        ↓
Staff completes physical delivery
        ↓
Delivery confirmed
        ↓
Order marked delivered
```

### Existing Payment Infrastructure

The project already contains payment infrastructure including:

* Payment
* PaymentTransaction
* Paystack transaction initialization
* Payment fulfillment
* Public quotation payment callback

The Delivery payment workflow should extend and reuse this existing payment foundation rather than creating a second independent payment system.

Before implementation, the existing payment models, migrations, Paystack initialization, fulfillment logic, and public payment flow must be inspected.

### Implementation Boundary

The next implementation unit is:

```text
Delivery Center Navigation
        ↓
Delivery Show Contact Selection
        ↓
Delivery Payment Arrangement
        ↓
Secure Delivery Activation Invitation
```

The customer-facing activation page and Paystack integration will be implemented only after the existing payment architecture has been inspected and the correct integration boundary is established.

### Current Status

```text
Workflow: APPROVED
Delivery module: IMPLEMENTED
Delivery RBAC: IMPLEMENTED
Delivery focused tests: VERIFIED — 4 passed / 12 assertions
Delivery contact-selection workflow: NOT IMPLEMENTED
Delivery payment arrangement: NOT IMPLEMENTED
Secure activation invitation: NOT IMPLEMENTED
Customer activation page: NOT IMPLEMENTED
WhatsApp notification: DEFERRED
Paystack Delivery balance integration: NOT IMPLEMENTED
Full application suite: NOT YET GREEN — previous known state was 335 passed / 16 failed
```

### Next Action

Inspect the existing payment and Delivery presentation architecture before making code changes.

Required inspection targets:

```text
app/Models/Payment.php
app/Models/PaymentTransaction.php
database/migrations/2026_09_27_070000_create_payments_table.php
database/migrations/2026_09_27_040927_create_payment_transactions_table.php
app/Actions/Payments/InitializePaystackTransaction.php
app/Actions/Payments/FulfillVerifiedQuotationPayment.php
app/Http/Controllers/DeliveryController.php
resources/views/deliveries/index.blade.php
resources/views/deliveries/show.blade.php
resources/views/layouts/app.blade.php
```

No implementation should begin until this inspection establishes how the existing payment and contact structures should be extended.


---

## 2026-10-04 — Delivery Pay Now → Paystack Balance Payment: APPROVED

### Milestone

The Delivery customer activation workflow is being extended so that the **Pay Now** option becomes a real Paystack payment flow for the Order's outstanding balance.

### Approved Workflow

The Delivery Pay Now lifecycle will be:

1. Customer opens the secure Delivery activation link.
2. System identifies the associated Order and quotation.
3. System calculates the outstanding balance from completed `Payment` records.
4. Customer selects **Pay Now**.
5. The system initializes a Paystack transaction for the exact outstanding balance.
6. The customer completes payment through Paystack.
7. The existing Paystack transaction verification infrastructure processes the payment.
8. A completed `Payment` record is created for the delivery balance.
9. The Order payment calculation reflects the completed balance payment.
10. Once the full Order amount has been paid, the Order Show displays **Paid in Full**.
11. Physical Delivery remains a separate staff-controlled completion step.
12. Delivery is only marked confirmed after the customer activation/payment requirements and physical delivery confirmation are satisfied.

### Architecture Decision

The existing quotation Paystack infrastructure will be reused.

No separate Delivery payment gateway or duplicated Paystack verification system will be introduced.

The Delivery payment represents the **outstanding balance**, not a second copy of the original quotation payment.

### Payment Calculation Rule

Outstanding balance:

`Order Total - SUM(completed Payment records for the quotation)`

The calculated balance must be greater than zero before a Pay Now transaction is initialized.

The system must not rely on `QuotationRecipient.amount_paid` as the final payment ledger because that field represents the existing quotation payment state.

### Payment Record

When the Paystack transaction is successfully verified, the resulting completed payment must reference:

- organization
- quotation
- the existing quotation recipient associated with the Order contact
- the verified Paystack payment transaction
- the actual delivery balance paid
- Paystack as the payment method
- the verified transaction reference

No new quotation recipient should be created for Delivery Pay Now.

### Security Boundary

The public Delivery activation token identifies the specific Delivery recipient and associated Order.

The payable amount must be calculated server-side.

The client must never be trusted to submit the balance amount.

Paystack callback/verification must remain the authority for successful payment.

### Delivery State Boundary

Successful Pay Now payment does not by itself mean the physical Order has been delivered.

Payment completion and physical Delivery completion remain separate states.

The Delivery staff confirmation workflow will continue to handle physical completion.

### Current Status

- Delivery customer activation workflow: IMPLEMENTED
- Pay on Delivery activation: IMPLEMENTED
- Delivery balance ledger/payment recording: IMPLEMENTED
- Delivery Pay Now through Paystack: APPROVED — NEXT BUILD UNIT
- Existing quotation Paystack infrastructure: REUSE
- New Delivery-specific Paystack gateway: NOT APPROVED
- Full payment status calculation: IMPLEMENTED
- Full suite: NOT GREEN; existing 16 failures remain under investigation
- Commit: BLOCKED until the relevant implementation and regression tests are green

### Next Production Unit

Trace the existing quotation Paystack initialization and verification flow, then extend it to support a Delivery activation payment whose server-calculated amount is the outstanding Order balance.

The next implementation must cover:

1. Delivery Pay Now server-side balance calculation.
2. Paystack initialization using the existing payment infrastructure.
3. Delivery-specific transaction context.
4. Successful Paystack verification.
5. Creation of the completed balance `Payment`.
6. Prevention of duplicate balance payments.
7. Customer return/success handling.
8. Regression tests for the Delivery Pay Now flow.
9. Browser verification of the complete customer journey.


---

## 2026-10-04 — Delivery Confirmation Financial Integrity: VERIFIED

### Milestone

The Delivery confirmation workflow has been verified to enforce the business meaning of **completed delivery**:

> Confirming a Delivery represents physical delivery completion and collection of any outstanding Order balance.

### Verified Behavior

When an authorized user confirms an activated Delivery:

* The outstanding Order balance is calculated from completed Payment records.
* If an outstanding balance exists, the balance is recorded as a completed Payment using the selected payment arrangement.
* The Delivery is marked `confirmed`.
* The Order is marked `delivered`.
* The confirmation and balance Payment occur within the same database transaction.
* If the Order was already fully paid, no duplicate balance Payment is created.
* The resulting completed Payment total equals the Order total.

### Regression Test

`tests/Feature/DeliveryTest.php` was strengthened to verify the final financial invariant.

Verified command:

```text
php artisan test tests/Feature/DeliveryTest.php
```

Result:

```text
Tests:    4 passed (14 assertions)
```

### Data Integrity Note

An existing historical Order, `ORD-000006`, remains financially incomplete despite being marked delivered. Its outstanding balance is ₦33,280.

This record is not being automatically modified. No payment record will be fabricated. Any reconciliation must be based on evidence of whether the outstanding balance was actually collected.

### Boundary

The current Delivery confirmation workflow is considered correct for new transactions.

Historical financial inconsistencies remain a separate reconciliation task and must not be used as justification for weakening the Payment ledger or displaying an inaccurate `Paid in Full` status.

### Next Step

Investigate and determine the appropriate controlled reconciliation path for historically delivered Orders with outstanding balances before making any data correction.


---

## 2026-10-04 — Delivery Payment Resolution & Financial Completion: VERIFIED

### Milestone

The Delivery completion workflow has been verified and refined so that delivery completion can correctly resolve the quotation payment recipient even when older or manually-created quotations do not contain a direct contact or quotation recipient.

### Completed

- Delivery completion continues to require:
  - Delivery activation.
  - A selected payment arrangement.
  - An Order in `ready` status.
  - A valid quotation.
- Quotation payment recipient resolution now follows this order:
  1. Use the quotation contact when available.
  2. If the quotation has no contact, fall back to the organization's primary active contact.
  3. Locate the existing `QuotationRecipient` for that contact.
  4. Create the missing `QuotationRecipient` when necessary.
- Existing quotation recipients are preserved without attempting to overwrite their email value.
- New quotation recipients require a valid contact email because `quotation_recipients.email` is non-nullable.
- Delivery completion continues to record any outstanding balance as a completed payment.
- The final payment invariant remains enforced: completed payments must equal the Order total after successful balance collection.
- Historical/manual quotation data is handled without weakening database constraints.

### Verification

Focused Delivery feature tests verified successfully:

- 4 tests passed.
- 14 assertions passed.

The previously encountered `quotation_recipient.email` integrity error was resolved without weakening the database schema.

### Financial Integrity

The Delivery completion workflow now maintains the same ledger behavior for outstanding balances regardless of whether the quotation recipient existed before the Delivery workflow or had to be resolved/created during completion.

No payment is fabricated for historical records outside the actual Delivery completion transaction.

### Next Objective

Implement the third Delivery payment arrangement:

**Already Paid Offline → Administrative Verification**

Target workflow:

`Offline Payment Claim → Admin/Super Admin Review → Confirm or Reject`

- Rejection returns the Delivery workflow to an actionable state.
- Confirmation records the outstanding amount as a completed offline payment.
- Confirmation then marks the Delivery as completed and the Order as delivered.
- Only Admin and Super Admin may approve or reject the offline-payment claim.
- Pay Now and Pay on Delivery workflows must remain unchanged.


---

## 2026-10-04 — Delivery Offline Payment Review UI: VERIFIED

### Milestone

The Delivery `Already Paid Offline` review interface has been corrected so that offline payment claims remain accessible to authorized staff even before `activated_at` is set.

### Completed

- Moved the offline payment review panel outside the main Delivery `activated_at` conditional.
- Admin/Super Admin users with `deliveries.review_offline_payment` can now see the pending offline payment claim.
- Confirm Claim and Reject Claim controls remain protected by Laravel authorization.
- The review interface no longer depends on the customer having an activated Delivery.
- Preserved the existing Delivery activation and completion workflow.
- Applied the project dark-theme treatment to the offline payment review panel for proper contrast.
- Existing offline payment rejection/resubmission workflow remains intact.

### Workflow Boundary

The Delivery lifecycle now correctly supports:

Customer selects **Already Paid Offline**
→ Offline Payment Claim = Pending
→ Admin/Super Admin Review
→ Confirm or Reject
→ Confirm = Delivery can be completed
→ Reject = Customer can activate the Delivery again using the available payment options.

### Next Financial Objective

Extend the same offline-payment capability upstream to **Quotations and Quotation Activation**.

The next design/build should investigate and define:

- How a quotation recipient/customer activates a quotation.
- Where the customer can select **Already Paid Offline** during quotation activation.
- How an offline quotation payment claim is recorded.
- Which staff permissions can review the claim.
- Admin/Super Admin confirmation and rejection workflow.
- How confirmed offline quotation payments are recorded against the quotation.
- How quotation balance calculations respond to confirmed offline payments.
- How rejected claims allow the customer to retry activation/payment selection.
- How the quotation offline-payment lifecycle connects cleanly to the later Order and Delivery financial lifecycle.

### Guardrail

Do not duplicate the Delivery implementation blindly. First establish the existing Quotation activation/payment architecture and define the financial state transitions so that one payment cannot be counted twice across Quotation, Order, and Delivery.

### Status

**Delivery offline-payment review UI: VERIFIED**

**Next: Quotation Offline Payment Collection + Activation**


---

## 2026-10-04 — Deployment Readiness: Brand & Public Website Layer — PLANNED

### Strategic Direction

The current financial and fulfillment workflow is paused at a stable checkpoint.

The next phase will shift focus from internal operational workflow development to preparing Oneyard Outfitters for public presentation and deployment.

### Objective

Establish a professional public-facing Oneyard Outfitters website and brand layer around the existing Laravel application without disrupting the authenticated institutional supply and fulfillment system.

### Planned Public Pages

#### 1. Welcome / Home

The landing page will introduce Oneyard Outfitters clearly and establish the company's primary positioning.

Planned sections:

- Oneyard Outfitters introduction
- Institutional supply and uniform positioning
- Core products and services
- How the Oneyard process works
- Why organizations work with Oneyard
- Strong contact CTA
- Email as the primary contact channel
- WhatsApp as a secondary contact option

#### 2. About

The About page will explain:

- Who Oneyard Outfitters is
- What the business supplies and produces
- Institutional and organizational focus
- Approach to procurement and production
- Quality-focused workflow

Only confirmed business information will be published. Unsupported company history, claims, testimonials, certifications, statistics, or regulatory claims must not be invented.

#### 3. FAQ

The FAQ will answer common questions around:

- Products and services
- Custom uniforms
- Institutional orders
- Procurement
- Quotations
- Production
- Quality control
- Payments
- Delivery
- How organizations can get started

#### 4. Contact

Build a proper contact system with **email as the primary communication channel**.

Planned contact form fields:

- Name
- Organization
- Email
- Phone
- Subject/category
- Message

Requirements:

- Laravel server-side validation
- CSRF protection
- Spam/rate protection where appropriate
- Email notification to the configured business address
- Clear success and validation/error states
- Production-safe mail configuration

WhatsApp will be provided as a secondary direct-contact option rather than replacing the email workflow.

### Brand/UI Refinement

The public-facing layer will establish a consistent Oneyard visual identity across:

- Navigation
- Typography
- Colors
- Buttons
- Cards
- Forms
- Alerts
- Footer
- Responsive layouts
- Accessibility and contrast

The existing application interface should remain consistent with the new brand rather than becoming a disconnected public website.

### Deployment Readiness

After the public-facing layer is complete, perform a dedicated deployment-readiness pass covering:

- Production environment configuration
- Database configuration
- Mail configuration
- Queue configuration
- Storage
- Cache/config optimization
- Vite production build
- Route verification
- Migration verification
- Authorization/security review
- Full automated test suite
- Browser verification of public pages
- Browser verification of critical authenticated workflows

### Development Boundary

Do not expand the quotation offline-payment workflow at this stage.

The next implementation focus is the **public Oneyard Outfitters brand and website layer**.

The existing institutional supply, quotation, order, production, quality control, delivery, and payment workflows remain intact and should not be unnecessarily refactored during this phase.

### Planned Implementation Sequence

**Brand Foundation → Welcome Page → About Page → FAQ → Contact/Email → WhatsApp CTA → UI Refinement → Deployment Readiness → Full Test → Browser Review → Production Release**

### Status

**PLANNED — Ready to begin Brand Foundation and Welcome Page**


---

## 2026-10-05 — Test Suite Restored to Green; Branch State Reconciled

**Type:** TEST / FIX / DOCUMENTATION
**Status:** COMPLETED / VERIFIED

### Verified (user-run output)
- Full suite: 364 passed / 1253 assertions / 0 failed. The 16 failures logged on 2026-10-02 were reduced to 2 by earlier work (not individually logged), then fixed.
- The 2 remaining failures were stale tests, not application bugs:
  - ExampleTest expected `/` to redirect to `/dashboard`; `/` is now the public welcome page (`Route::view('/', 'welcome')`). Test updated to assert 200 and the welcome view.
  - RbacTest expected 58 permissions; the seeder has 59. Added `deliveries.review_offline_payment` to the expected list.
- Removed 18 zero-byte stray files from the project root (names such as `access_token`, `activationToken`, `trackingToken`, `order_number,`); never committed.

### Git state
- main remains at acacf60. Branch wip/coordinator-check-offers carries: e0dbe77 (coordinator check, offer selection, photo refinement), dccf71f (delivery offline payment review), e8d2ca2 (public website and responsive app shell), b76224b (test fixes), 9d8cd09 (transactional email template updates).

### Findings (code and tests observed, behaviour not reviewed)
- Public views exist and are committed: welcome, about, faq, contact, how-it-works. Browser verification not logged.
- Six transactional email templates were rewritten (9d8cd09); Blade compiles (`view:cache` passed); rendering not verified.
- Procurement offer award/selection (accept/reject, accepting one rejects other submitted offers, submission blocked after acceptance) is covered by tests in ProcurementOfferTest. Earlier log entries said "not started".

### Not yet verified
- No automated tests found for Coordinator Check, Delivery activation, Pay on Delivery or the offline-claim review.
- Open browser verification: procurement photo gallery, QC resubmission, public pages, email rendering.

### Next
Harden Coordinator Check (tests, status filter, row lock), browser-verify open items, merge to main, then Deployment Readiness.

---

## 2026-10-07 — Public Contact → Lead Capture with Email: IMPLEMENTED + VERIFIED

### Milestone

The public Contact workflow has been completed and verified as a working lead-capture pipeline.

The public contact form now collects and persists the visitor's email address alongside the existing enquiry information. The submission is processed through the Laravel `PublicContactController`, stored in the `leads` table, and then handed off to WhatsApp for direct conversation with Oneyard Outfitters.

### Implemented

- Added email collection to the public Contact form.
- Added server-side email validation.
- Added email persistence to `Lead::create()`.
- Confirmed the `Lead` model accepts the email field.
- Applied the Leads database migration to the active application database.
- Confirmed the public AJAX submission uses the project's existing jQuery pattern.
- Preserved CSRF protection on the public form.
- Updated the WhatsApp handoff message to include the submitted email address.
- Preserved the official Oneyard Outfitters WhatsApp contact number.

### Verification

- Browser contact-form submission: **PASSED**
- Lead creation in database: **PASSED**
- WhatsApp handoff: **PASSED**
- Full automated test suite: **379 passed**
- Assertions: **1,309**
- Failures: **0**
- Test duration: **23.20s**

### Root Cause Resolved

The initial HTTP 500 encountered during browser verification was traced to the `leads` table not yet being present in the active MySQL database.

The Lead migration was subsequently applied successfully. No frontend architecture change was required to resolve the 500.

### Status

**IMPLEMENTED + VERIFIED**

The public Contact → Lead Capture workflow is closed for this production unit.

### Next Step

Proceed to the next approved Oneyard production unit. Do not reopen this feature unless a new defect or requirement is identified.



---

## 2026-10-07 — Lead Management Navigation & RBAC Visibility: VERIFIED

### Milestone

Lead Management navigation and permission-controlled visibility have been completed and browser-verified.

### RBAC Resolution

The Lead navigation was initially not visible to Super Admin because the existing database `super-admin` role had not yet received the newly introduced Lead permissions.

The existing `RbacSeeder` was inspected and confirmed to use:

- `Permission::updateOrCreate()` for permission definitions.
- `Role::updateOrCreate()` for role definitions.
- `$role->permissions()->sync($permissionIds)` to synchronize each role's permissions from the seeder definition.

The existing RBAC synchronization mechanism was therefore used rather than introducing a separate permission-assignment mechanism.

After synchronization, the Super Admin role was verified to contain:

- `leads.view`
- `leads.create`
- `leads.update`
- `leads.assign`
- `leads.convert`

No `leads.delete` permission was introduced.

### Browser Verification

Verified while authenticated as Super Admin:

- Desktop Leads navigation is visible.
- Mobile Leads navigation is visible.
- Dashboard Leads management card is visible.
- Leads navigation links to `/leads`.
- Leads navigation active state displays correctly.
- Permission-controlled navigation visibility functions correctly.

### Architectural Integrity

No changes were made to the Lead policy, authorization architecture, routes, or navigation permission checks to bypass RBAC.

The authorization chain remains:

`@can('viewAny', Lead::class)` → `LeadPolicy::viewAny()` → `User::hasPermission('leads.view')` → role-permission relationship.

### Verification Status

**VERIFIED**

The Lead Management navigation and Super Admin RBAC visibility are now confirmed working in the browser.

### Testing Note

No additional automated test suite was executed for this milestone. The issue was isolated to stale database role-permission synchronization, and browser verification was the appropriate final verification step.

### Next Step

Continue Lead Management workflow review from the current verified UI state before beginning the next production unit.
---

## 2026-10-10 — Procurement Offers & Display Rework — SCOPE CHANGE (design pending)

### Change Requested
- Accepting a procurement offer must NOT auto-reject other offers; multiple offers may be accepted per procurement.
- On acceptance, send a WhatsApp message with offer details to the offering staff member.
- Procurement Center index changes from table to card grid (3–4 per row), first photo on top, details below.

### Decision / Change Control
- Supersedes the 2026-10-05 behaviour: "accepting one offer rejects other submitted offers; submission blocked after acceptance". Existing ProcurementOfferTest cases for these rules will be rewritten.
- Lead Management workflow review paused; procurement takes priority per user direction.

### Status
DESIGN PRESENTED — awaiting WhatsApp mechanism decision (Cloud API vs wa.me link) and CONTINUE. No code changed or verified.

### Next
Inspect offer controller/model/policy, procurement index view and ProcurementOfferTest; finalize design; build backend acceptance change first.

### 2026-10-10 — Procurement Offers Stage 1A (revised): Acceptance Rule — IMPLEMENTED (not yet verified)
- Decisions: multiple offers may be accepted per procurement with NO quantity cap; accepting an offer no longer auto-rejects others; WhatsApp notification via Cloud API (automatic).
- ProcurementOfferController::accept() now only marks the selected offer accepted (auto-reject removed; cap, if applied earlier, removed).
- Tests: rewrote test_accepting_one_offer_rejects_other_submitted_offers; added multi-accept-beyond-quantity test.
- Pending: run ProcurementOfferTest; Stage 1B (submission rule: remove accepted-offer blocks in store(), ensureAcceptingOffers(), ProcurementPolicy::submitOffer(), likely StoreProcurementOfferRequest; rewrite 2 blocking tests); Stage 2 users.phone; Stage 3 Cloud API job + Meta template; Stage 4 card grid.


### 2026-10-10 — Procurement Offers Stage 1B: Submission Stays Open After Acceptance — IMPLEMENTED (not yet verified)
- Removed accepted-offer submission blocks: ProcurementOfferController::store() (row lock retained for 3-offer limit), ensureAcceptingOffers(), ProcurementPolicy::submitOffer() (and unused import), and the Submit Offer condition in procurements/show.blade.php (2 places).
- StoreProcurementOfferRequest verified to have no accepted-offer rule; unchanged.
- Offer collection now closes only by procurement status (not `ready`) or offer deadline.
- Tests: replaced the two "blocked after acceptance" tests with "remains open after acceptance" equivalents.
- Pending: run ProcurementOfferTest and --filter=Procurement; browser check; Stage 2 users.phone; Stage 3 Cloud API; Stage 4 card grid.

### 2026-10-10 — Procurement Offers Stage 2: Staff Phone Number — IMPLEMENTED (not yet verified)
- Added nullable users.phone (migration 2026_10_10_000000), User #[Fillable] updated.
- StoreStaffRequest/UpdateStaffRequest: phone nullable, E.164 regex (^\+[1-9]\d{7,14}$), formatting chars (space - ( ) .) stripped in prepareForValidation; local-format numbers rejected.
- StaffController: store saves phone; update changes phone only when the key is present (omitted key preserves existing value, blank clears).
- Staff create/edit views: Phone number (WhatsApp) field added. Staff show view not changed (not inspected).
- Tests: tests/Feature/Staff/StaffPhoneTest.php (6 tests). UserPolicy not inspected; test helper assumes users.view/create/update suffice.
- Purpose: recipient number for Stage 3 WhatsApp Cloud API notification on offer acceptance.
- Pending: migrate, run Staff tests + full suite, browser check; Stage 3; Stage 4 card grid. Remember to run migrate on any other environment before deploy.

### 2026-10-10 — Test Run: 394 passed / 1 failed (1355 assertions)
- Only failure: OrderTest "notification token only grants access to …" (line ~491). Cause: flaky assertion — checked that the public URL does not contain '/<order id>' as a substring; the random access token started with "1" and the order ID was 1. Application behaviour correct (token random, URL does not expose order ID as the path segment).
- Fix: assert parse_url path !== '/public/orders/<order id>' instead of a substring check. Pending re-run.
- Total test count (395) equals the previous run, so Stage 3 (ProcurementOfferWhatsAppTest, 7 tests) is not confirmed in this run; run that file explicitly.
- Stage 2 phone tests: not reported failing in this run (inferred passing; unconfirmed).

### 2026-10-10 — Test Run: 402 passed / 1376 assertions / 0 failed
- ProcurementOfferWhatsAppTest: 7 passed. Stage 3 (WhatsApp Cloud API job/action/config) VERIFIED at test level; live Meta send NOT yet performed (credentials/template pending; WHATSAPP_ENABLED defaults false).
- Stage 2 (users.phone) tests now passing. OrderTest flaky token assertion fix applied earlier (confirmed no recurrence in this run).
- Stage 1A/1B application to be confirmed via grep (not reported).

### 2026-10-10 — Procurement Offers Stage 4: Procurement Center Card Grid — IMPLEMENTED (not yet verified)
- procurements/index.blade.php: table replaced by card grid (1/2/3 columns, 4 at 2xl); first reference photo on top (placeholder if none, "+N" badge, same photo-modal data attributes), then status/priority badges, name, description, quantity, order/Independent, max unit price, required-by, offers count with accepted count, Submit Offer/View actions. Search, filters, pagination, modal unchanged.
- ProcurementController::index: added accepted_offers_count; page size 15 -> 12 (assumed; user did not specify).
- Tests: tests/Feature/ProcurementIndexCardsTest.php (4 tests).
- Pending: npm run build, run tests, browser verification (breakpoints, photo modal, empty state, pagination).

### 2026-10-10 — Verification Findings (grep)
- Stage 1A/1B CONFIRMED applied: auto-reject, "already has an accepted offer" blocks and policy accepted-offer check all absent (counts 0). Suite green (402) → verified at test level.
- Stage 4 partly applied: card view (data-procurement-card present, no <table>) and controller (accepted_offers_count, paginate(12)) applied; tests/Feature/ProcurementIndexCardsTest.php was missing (reason test count stayed 402). Re-issued test file only.
- Pending: view:clear, npm run build, run new tests (expect 406 total), browser verification of grid breakpoints/photo modal/placeholder/pagination.


---


## 2026-10-11 — Procurement Offers Rework: Browser-Verified; Live WhatsApp Setup PAUSED

CURRENT FEATURE: Delivery activation — resend after offline-claim rejection; WhatsApp channel for activation message
CURRENT STAGE: Diagnosis (files requested)
NEXT STEP: Inspect delivery code -> fix resend visibility -> design WhatsApp channel for approval
BLOCKERS: Meta WhatsApp template approval (procurement live send and any new WhatsApp template)

### Status
- Procurement Stages 1A–4 (multi-accept with no auto-reject, submissions open after acceptance, staff phone number, WhatsApp Cloud API job, card grid) browser-verified working per user report. Last full suite: 406 passed / 1390 assertions / 0 failed. Stage 3B (message wording v2, 9 variables, admin contact) was patched; its test result was not reported.
- WhatsApp live send NOT verified. Progress: (1) 401 code 190 — WHATSAPP_ACCESS_TOKEN was a 32-char non-token value (likely App Secret); corrected. (2) Now 404 #132001 "Template name does not exist in the translation" (offer 7) — template `procurement_offer_accepted_v2` (9 variables, Utility) not yet created/approved in Meta, or its language does not match WHATSAPP_TEMPLATE_LANGUAGE. Meta's sample `3p_direct_integration_test_template` (en_US, no variables) is for pipeline testing only.
- Decision: pause live WhatsApp setup; resume after the Meta template exists and is approved.

### Open / Pending (procurement WhatsApp)
- Create and approve the template; align language code; direct tinker send; retry failed job 11470eb6-7fd2-4ede-bf37-b1d6ad525f70 (never `queue:retry all`); decide fate of failed job c82a9b84-dbb9-4838-bc16-9409cc5934e3.
- Test-mode limits: recipients must be on Meta's allow-list; APP_URL is still http://localhost:10000 so in-message links are unusable on phones.
- Security follow-ups: Mailtrap credentials were pasted in chat (reset them); if a Meta App Secret was ever exposed, reset it; GIT_TOKEN in .env should move to a git credential manager.

### Known Issue Added
- ~35 failed mail jobs in failed_jobs (2026-09-27 to 2026-10-08): OrderCreated, PaymentConfirmed, OrderApproved, OrderApprovedInternal, DeliveryActivationInvitation. Cause not yet diagnosed.

### Next Work Queued (not started)
1. TROUBLESHOOT Delivery: when Admin/Super Admin rejects an Already-Paid-Offline claim, the "resend delivery activation" action must be shown again.
2. CHANGE: send the delivery activation message to the selected contact's WhatsApp (when available), in addition to email. Requires a separate approved WhatsApp template and its own design approval.

### 2026-10-11 — Delivery: Resend After Offline-Claim Rejection (TROUBLESHOOT) + WhatsApp Channel (DESIGN)
- Code read (DeliveryController, DeliveryPolicy, Delivery, DeliveryActivationRecipient, DeliveryActivationInvitation, deliveries/show.blade.php): rejectOfflinePayment() nulls payment_arrangement and activated_at, sets offline_payment_status=rejected, and resets all activation recipients to pending. show view displays the Send Activation Link(s) form when status != confirmed, activated_at is null, and an active contact has an email. By code the form should reappear after a rejection; the reported symptom is NOT reproduced by reading. Cause undetermined (hypotheses: another path leaves activated_at set; no contact with email; customer-side page). Evidence requested: staff-page state after rejection, DB dump of rejected delivery + recipients, public activation controller/view, DeliveryTest helpers. Plan: reproduction test (reject -> show -> assert form visible).
- Observation: sendActivationInvitations() authorizes with 'view' only (deliveries.view); stricter permission under consideration. Not changed.
- Customer is not notified when a claim is rejected; open question whether the resent message should mention it.
- DESIGN (awaiting approval): WhatsApp channel for delivery activation invitations. contacts.whatsapp already exists. New SendDeliveryActivationWhatsApp job reusing SendWhatsAppTemplate; number normalizer (assumed default country code 234); template delivery_activation_invitation (Utility, 3 variables); recipients migration (whatsapp snapshot, whatsapp_notified_at; email nullability to be confirmed); selection filter to include contacts with email OR whatsapp; email unchanged. Dependencies: Meta template approval, customer opt-in, public APP_URL. Four failed DeliveryActivationInvitation email jobs (2026-10-04, 2026-10-08) still undiagnosed.
- No code changed.
### 2026-10-11 — Delivery Access, Offline-Payment Rejection and Reactivation

**Implemented**
- Delivery staff can view delivery details without requiring the separate `orders.view` permission.
- Delivery confirmation redirects back to the delivery detail page.
- Rejecting an offline-payment claim restores the activation invitation workflow.
- Activation links can be resent after a rejected offline-payment claim.

**Verification**
- Browser workflow: user confirmed working.
- `php artisan test tests/Feature/DeliveryTest.php`: 5 passed, 18 assertions.
- `php artisan test tests/Feature/DeliveryRejectionResendTest.php`: 2 passed, 15 assertions.
- Combined focused result: 7 passed, 33 assertions, 0 failures.

**Boundary**
- Live WhatsApp delivery activation notifications are not claimed as implemented or verified. WhatsApp integration remains a separate task requiring approved configuration and template details.

### 2026-10-11 — Test Run: 418 passed / 1442 assertions / 0 failed
- Total = 406 + DeliveryRejectionResendTest (2) + QuotationIndexTest (10), inferred from arithmetic (per-file output not seen). Delivery: fresh rejection returns the activation form (confirmed by passing tests); delivery #8 remains stale legacy data — repair command not yet reported as run.
- Quotation index (Stage 1): green at test level. Browser verification pending (in-place search/filter/pagination, URL sync, Back/Forward, Clear, Ctrl-click, empty states, mobile layout).
- Next: Stage 2 — quotation show restructure, sidebar Quotations link, @section('title'), shared badge on organization quotations partial. Pricing decision (A keep copy-from-specification / B restore zero-price creation) still open; create page and store() on hold.

### 2026-10-11 — Orders Pages Added to Redesign — ANALYSIS / DESIGN (no code changed)
- Scope extended: orders index/show/edit restyled and in-place pagination added; to be done together with quotation Stage 2 (show, nav link, page title) before the git commit. Quotation pricing decision (A copy-from-specification / B zero-price) still open; create page on hold.
- Findings (orders/show): flash and first-error rendered twice (layout already prints session('status') and errors->first(); procurement index and delivery show do the same); contacts queried in the view (approve + resend); paid/balance computed 3 times with inconsistent rounding; delivery badge prints expected_delivery_days (original estimate), not remaining days as logged on 2026-09-27, and shows for delivered/cancelled orders; payment card label omits paid_offline ("Not Selected") and lists payments without status while totals count only completed; inline <script> for delivery modal; approve/resend contact forms duplicated and allow contacts without email; status badge hand-built with logic differing from index; ~1,100-line single file.
- Findings (orders/index): full-page reload, no count, no coordinator/delivery columns, non-nullsafe relations, Clear always visible; known issue (status filter omits ready_for_quality_control) to be checked in OrderController.
- Findings (orders/edit): heading "Update Order" vs button "Edit Delivery Estimate"; days and date inputs can contradict; duplicate Cancel; no flash.
- Proposed: generic data-attribute list module (ajax-list.js) replacing quotations-index.js, used by quotations and orders indexes; orders table partial + controller partial responses; orders/show split into partials preserving all ids/data hooks; single source for paid/balance; remaining-days badge; paid_offline label; payment status column; delivery modal JS externalised; edit page rename + days/date sync; shared order status badge; de-duplicated flash/errors on these pages; commits split into (1) procurement/WhatsApp/staff phone, (2) delivery test, (3) quotation + order views.
- Awaiting: git status, OrderController, OrderPolicy, Order model, update-order request, order-coordinator.js, production-plan.js, route list, existing assertSee tests; answers to 6 questions.
- Paused: delivery stale-row repair (not reported run), delivery WhatsApp channel design approval, procurement WhatsApp live setup (Meta template).


### 2026-10-12 — Order Approval WhatsApp Notifications (IMPLEMENTED / TESTED)

**Completed**
- Integrated queued WhatsApp notifications into initial order approval and resend approval.
- Uses the selected organization's contacts; prefers the contact's WhatsApp number and falls back to the phone number.
- Reuses the existing WhatsApp template sender with retry/backoff and terminal failure logging.
- WhatsApp remains disabled by default. Email notifications and order approval are preserved when WhatsApp is disabled.
- Added automated tests for selected-contact dispatch, disabled configuration, template payload, and skipping orders that are not approved.
- Isolated order feature tests from live WhatsApp HTTP requests.

**Verification**
- `php -l app/Jobs/SendOrderApprovedWhatsApp.php`: passed.
- `php artisan test tests/Feature/OrderTest.php tests/Feature/ProcurementOfferWhatsAppTest.php`: 29 passed, 125 assertions, 0 failures.
- Focused `git diff --check`: no whitespace errors reported.

**Release boundary**
- Code and focused automated tests verified; Meta template approval, production credentials, public tracking URL configuration, and live recipient delivery remain unverified.
- Do not enable live WhatsApp delivery until the template and production configuration are verified.

## 2026-10-12 — Public Order Tracking and Notification Workflows

### Completed
- Redesigned the public order tracking page with responsive order details, status progress, delivery estimates, organization information, primary contact details, and order items.
- Corrected the public order view to use the shared public layout.
- Verified notification-token access restrictions and public order tracking behavior.
- Continued order approval and quotation notification workflow improvements.

### Verification
- `php artisan test tests/Feature/OrderTest.php tests/Feature/QuotationTest.php tests/Feature/QuotationIndexTest.php`
- Result: 58 tests passed, 310 assertions.
- `git diff --check` passed for the reviewed order view, public layout, order tests, and routes.
- Full working-tree whitespace checks still report issues in `resources/js/app.js` and `resources/js/quotations.js`.

### Outstanding
- Live WhatsApp delivery and Meta template approval have not been verified.

---

## 2026-10-14 — Staff Password Reset: IMPLEMENTED

### Stage
**IMPLEMENTED — INCLUDED IN COMMIT `8b39dcc`; AUTOMATED TEST SUITE PASSED**

The password-reset implementation is committed. The latest full test suite passed, including the committed password-reset feature tests. This establishes automated test success; it does not independently establish live email delivery or browser verification.

### Objective

Implement a secure staff password-reset workflow using the existing Laravel Fortify authentication infrastructure. Staff members who forget their passwords must be able to request a reset link by email, set a new password, and subsequently log in with the new credentials.

### Confirmed Findings

- Laravel Fortify is already configured to use the `users` password broker.
- Fortify's password-reset feature is enabled.
- The login view already contains a conditional `Forgot password?` link.
- The following password-reset routes already exist:
  - `GET forgot-password` — `password.request`
  - `POST forgot-password` — `password.email`
  - `GET reset-password/{token}` — `password.reset`
  - `POST reset-password` — `password.update`
- `config/auth.php` currently sets the password-reset token expiry to **60 minutes**; the required expiry is **10 minutes**.
- Fortify's installed `PasswordResetLinkController` delegates reset-link requests to Laravel's password broker and chooses different success and failure response contracts according to the broker result.
- `PasswordValidationRules` already requires a password, applies Laravel's default password rule, and requires confirmation.
- The initial search did not identify password-reset view files under `resources/views` matching `password` or `reset`. The actual view resolution and available Fortify response implementations still need to be checked.
- No application code has been changed as part of this investigation.

### Required Behaviour

1. Staff can open the password-reset request page from the login screen.
2. The request form accepts an email address.
3. A reset email is sent only when the email belongs to an eligible, registered staff account in the `users` table.
4. An unregistered email must not receive a reset email or generate a usable reset token.
5. The public response should not disclose whether an email address is registered.
6. Reset tokens must expire after **10 minutes** and must not be reusable after a successful reset.
7. The reset page must require a new password and matching confirmation.
8. Inactive staff accounts must not be able to use password reset to bypass the application's account-activation restrictions.
9. Existing Fortify authentication and password-reset mechanisms should be reused instead of introducing a separate token implementation.

### Implementation Plan

1. **Inspect the existing implementation**
   - Review Fortify's success/failure response classes and view-response bindings.
   - Check `FortifyServiceProvider`, `User`, `ResetUserPassword`, existing authentication views, and current test conventions.
   - Determine how inactive users are handled by the password broker and reset flow.

2. **Implement the request and response behaviour**
   - Preserve the existing Fortify routes and secure password-broker mechanism.
   - Configure a 10-minute token lifetime.
   - Provide the necessary request and reset views if they are missing.
   - Return a consistent public-facing response for registered and unregistered email addresses while sending mail only to eligible registered accounts.
   - Ensure inactive accounts cannot reset their passwords.

3. **Verify password replacement**
   - Require a valid reset token, a new password, and matching password confirmation.
   - Confirm that a successful reset updates the stored password and permits normal login.
   - Confirm that expired, invalid, and previously used tokens cannot reset a password.

4. **Add focused automated tests**
   - Registered email: reset notification is sent.
   - Unregistered email: no reset notification is sent.
   - Registered and unregistered requests: equivalent public-facing response.
   - Inactive account: reset is denied and no reset notification is sent.
   - Token expiry is configured for 10 minutes.
   - Valid token and matching password confirmation: password changes successfully.
   - Missing or mismatched confirmation, invalid token, expired token, and reused token: reset is rejected.
   - Existing authentication tests continue to pass.

5. **Review and verify**
   - Run the focused password-reset tests.
   - Run the relevant authentication tests, then the full test suite.
   - Inspect the final diff and verify the request and reset flows in the browser.
   - Record actual test results and any remaining limitations before claiming the feature is verified.

### Current Status and Next Action

**No implementation or test results are claimed at this stage.**

Implementation and automated tests are now committed. Any remaining work should be driven by a specific failing test, security review finding, or unverified operational requirement rather than repeating the completed implementation.

---


## 2026-10-14 — Staff Onboarding: IMPLEMENTED

### Committed Scope
- Staff onboarding invitation flow and onboarding token persistence.
- Staff onboarding email template and invitation mail class.
- Onboarding controller and invitation view.
- Password setup and `password_set_at` tracking.
- Staff onboarding WhatsApp job integration.
- Staff management updates and automated feature tests.

### Verification
- Included in commit `8b39dcc`, pushed to `origin/wip/coordinator-check-offers`.
- Latest full test suite: 454 passed, 1,603 assertions, 0 failures.
- Blade view cache completed successfully.

### Verification Boundary
The full automated suite and Blade cache passed. Live WhatsApp delivery, external messaging configuration, and any unreported browser checks are not claimed as verified.

## 2026-10-14 — Staff Wallet and Weighted Earnings Design — IN PROGRESS

### Status
DESIGN IN PROGRESS — NOT APPROVED FOR IMPLEMENTATION.

No wallet or earnings code, migrations, models, controllers, routes, or UI should be implemented until the complete design has been reviewed and explicitly approved.

### 1. Objective
Design an auditable staff wallet and earnings system. Each staff member will have a wallet where earnings from eligible business activities are recorded.

Only active staff may earn. Eligibility requires the staff member to have been active when performing the qualifying work and to remain active when the earnings pool is finalized.

### 2. Earnings Pool
- Trigger: successful delivery of an order.
- Pool rate: 5% of the final approved quotation amount applicable to the delivered order.
- Approved quotation revisions must be accounted for.
- The quotation version and exact amount used must be retained with the finalized calculation.
- The 5% is the total staff pool for the order, not 5% per staff member.
- The pool is allocated using weighted contribution points, not profit.
- Example: a final approved quotation of ₦500,000 produces a pool of ₦25,000.

### 3. Order Participation
- Use existing order workflow assignments and records automatically wherever possible.
- Authorized users may manually assign missing contributions.
- Manual assignments must record who made the assignment, when it was made, the affected activity and staff member, and the reason.
- Eligible activities may include order coordination, procurement, production, quality control, delivery, finance/payment reconciliation, and management oversight.
- A staff member who performs multiple qualifying activities may accumulate points across those activities.
- The rules for multiple staff performing the same activity still need final approval.

### 4. Super-Admin Oversight
- The super-admin receives management-oversight points automatically on every qualifying delivered order, as explicitly requested.
- This automatic oversight allocation is an exception to the ordinary requirement for an operational activity assignment.
- The number of oversight points and treatment of multiple super-admin users remain to be finalized.

### 5. Draft Point Schedule — NOT APPROVED
The following values are proposals only:
- Order coordination and follow-up: 3 points.
- Procurement and supplier coordination: 2 points.
- Production execution: 2 points.
- Quality inspection and approval: 1 point.
- Delivery and confirmation: 2 points.
- Finance/payment reconciliation, when applicable: 1 point.
- Super-admin management oversight: 1 point per qualifying delivered order.

Proposed calculation:
- Pool = final approved quotation amount × 5%.
- Staff share = pool × (staff member's eligible points ÷ total eligible points).
- If several staff members perform the same activity, the current recommendation is to divide that activity's baseline points among them rather than multiply the activity's total weight.
- Rounding must be deterministic, and the sum of allocations must equal the pool exactly.

The complete activity list, weights, point-splitting rules and eligibility conditions remain subject to review and approval.

### 6. Finance Review and Finalization
- Delivery triggers preparation of the earnings pool.
- The system prepares a draft from the quotation and workflow records.
- Participant eligibility and active-status requirements are validated.
- An authorized finance user independently reviews and finalizes the pool.
- A second approver is NOT mandatory under the current design decision.
- Finance may correct draft participants or allocations before finalization, subject to permissions and audit logging.
- Finalization must preserve the quotation version, pool amount, participants, points, calculated shares, reviewer identity and timestamp.
- Finalized entries must not be silently edited or deleted. Corrections must use auditable adjustments or reversals.

### 7. Proposed Wallet and Ledger
The wallet should be backed by an auditable transaction ledger rather than a freely editable balance.

Proposed transaction categories:
- Pending earnings.
- Finalized/available earnings.
- Adjustments and reversals linked to original entries.
- Payouts recorded separately from earnings.

Withdrawal rules, payout approval, outstanding-payment treatment, reversal triggers and reconciliation procedures remain undecided.

### 8. Proposed Permissions and Safeguards
- Staff can view their own wallet and earnings history.
- Organization-wide earnings visibility is restricted to authorized roles.
- Only authorized users can manually assign missing contributions.
- Only authorized finance users can review and finalize pools.
- Financial changes must preserve an audit trail.
- Duplicate pool generation for the same qualifying order must be prevented.
- Finalized calculations must be reproducible from retained source records and the applicable policy version.
- The final permissions must use Oneyard's existing authorization and policy conventions.

### 9. Decisions Confirmed by the User
1. Use weighted points to allocate the staff pool.
2. The total pool is 5% of the final approved quotation amount applicable to the delivered order.
3. Use existing workflow records automatically; permit authorized manual assignments for missing contributions.
4. Super-admin receives automatic management-oversight points on every qualifying delivered order.
5. Staff must be active when performing the work and when the pool is finalized.
6. Delivery triggers the process; an authorized finance user reviews and finalizes the pool.
7. An authorized finance user may finalize independently; no mandatory second approver.
8. Use the final approved quotation amount, including approved revisions, and retain the quotation version used.
9. The complete design must be approved before implementation.

### 10. Outstanding Design Decisions
- Approve the activity list and baseline point weights.
- Decide whether weights are fixed by a versioned policy or editable during individual finance reviews. Current recommendation: versioned policy; no ad hoc changes to weights during review.
- Finalize allocation when multiple staff perform the same activity.
- Clarify super-admin oversight points when more than one super-admin exists.
- Define whether and how finance/payment reconciliation qualifies for points.
- Define handling of staff deactivation between work completion and pool finalization.
- Define treatment of unpaid balances, partial payments, refunds, cancellations, disputes and post-delivery changes.
- Define pending versus available balances and when finalized earnings can be withdrawn or paid.
- Define reversal, adjustment, payout, rounding and reconciliation rules.
- Define authorization boundaries, audit requirements, acceptance criteria and test cases.
- Decide whether any finance review changes require additional review in exceptional cases.

### 11. Exact Resume Point
Continue the DESIGN phase. The next decision is whether contribution weights should be fixed in a versioned policy or editable during finance review. Recommendation: fixed, versioned policy, with authorized policy changes taking effect prospectively and historical calculations retaining their original version.

After that, resolve the remaining allocation, eligibility, payment, reversal and payout rules. Produce a complete design specification and acceptance criteria for explicit user approval.

Do not implement until the full design is approved.


---

## 2026-10-14 — Procurement Offer Delivery Confirmation

### Status
- **IMPLEMENTED:** Accepted procurement offers can be marked delivered once.
- **AUTOMATED TESTS PASSED:** Latest full suite reported 454 passed, 1,603 assertions, 0 failures.
- **BROWSER VERIFIED:** Delivery confirmation workflow reported working.
- **LOCAL MIGRATION APPLIED:** Delivery audit columns confirmed in the local database.

### Delivered Functionality
- Records actual delivered quantity, confirming staff member, timestamp, and optional delivery notes.
- Requires `procurement.manage` and the appropriate administrator or assigned coordinator authorization.
- Rejects quantities above the accepted offer quantity.
- Prevents an offer from being confirmed delivered more than once.
- Retains delivery confirmation details for audit and display.

### Scope Boundary
Delivery confirmation does not credit commission or modify a staff wallet. Commission calculation and crediting remain deferred until the wallet design is completed and approved.

### Repository Record
- Committed with staff onboarding and password-reset changes in commit `8b39dcc`.
- Pushed to `origin/wip/coordinator-check-offers`.
- Latest full test suite: 454 passed, 1,603 assertions, 0 failures.
- `php artisan view:cache` completed successfully.
- The worktree was clean after the commit and push.

### Next Step
Continue with targeted verification of any remaining operational requirements. Wallet implementation remains blocked pending completion and explicit approval of its design.

---

## 2026-10-14 — Staff Earnings Wallet: Implementation Checkpoint

### 1. Scope and business rules

The staff earnings wallet is being implemented as an auditable, order-based earnings pool and ledger. The agreed starting rule is that each successfully delivered order creates one total staff earnings pool equal to **5% of the final approved quotation amount applicable to that order**. The pool is shared according to configured contribution weights; it is not 5% per employee.

Key requirements to preserve:

- Delivery creates a pending pool. Finance independently reviews and finalizes it; a second approver is not mandatory.
- Finalization must be blocked until full payment and reconciliation have been verified.
- Preserve the applicable quotation/version reference, exact source amount, calculation and reproducible snapshot.
- Allocate one pool across eligible staff using configured contribution points.
- Prefer qualifying workflow assignments and records as contribution evidence; authorized manual assignments must record the actor, time, activity, staff member and reason.
- The super-admin receives management-oversight points for every qualifying delivered order.
- Staff must have been active when the qualifying work occurred and remain active when the pool is finalized.
- Finalized ledger entries must not be silently edited or deleted. Corrections require audited adjustments or reversals.
- Refunds, disputes and post-finalization corrections must use audited adjustments recovered from future earnings. Do not create automatic negative balances or force personal repayment.
- If no eligible staff remain, hold the pool pending an audited super-admin exception approval. Do not forfeit the pool or redistribute it to unrelated staff.
- Contribution weights remain configurable. Previously discussed example numbers were not approved and must not be hardcoded as the business rules.

### 2. Implemented

**Order earnings pool**

- Added `database/migrations/2026_10_14_145551_create_order_earnings_pools_table.php`.
- Added `app/Models/OrderEarningsPool.php`.
- Added `app/Actions/Earnings/CreateOrderEarningsPool.php`.
- Updated `app/Models/Order.php` so a transition to delivered triggers pool creation.
- The pool records the order, quotation reference and number, source amount, 5% rate, pool amount, source snapshot, delivery time and status.
- Pool creation is designed to be idempotent per order through `firstOrCreate` and a unique order constraint.
- Added delivery feature-test assertions for pending pool creation, the 5% calculation, quotation/snapshot data and repeated invocation.

**Allocation and weight-audit schema**

- Added `database/migrations/2026_10_14_151008_create_earnings_allocation_tables.php`.
- Added `app/Models/EarningsActivityWeight.php`.
- Added `app/Models/EarningsWeightAudit.php`.
- Added `app/Models/OrderEarningsContribution.php`.
- Added the contributions relationship to `OrderEarningsPool`.
- The schema supports configurable activity weights, an audit history for weight changes and per-pool contribution records with activity/source references, timestamps, actor/reason fields and active-at-activity status.
- The allocation migration was made tolerant of tables that already exist after the initial migration attempt encountered existing tables.

**Weight management action and permission**

- Added `app/Actions/Earnings/UpdateEarningsActivityWeight.php`.
- Added the `earnings.weights.manage` permission definition to `database/seeders/RbacSeeder.php`.
- The action requires an active actor with the management permission, validates the submitted weight details and audit reason, and writes a separate audit record when a weight is created or updated.
- This action has **not yet received its own focused test run**. Its behavior must not be described as verified until those tests pass.

### 3. Verification completed

- PHP syntax checks passed for the earnings-weight action and the RBAC seeder.
- The allocation migration was adjusted after the existing-table conflict. Confirm migration status before relying on it for subsequent migration work.
- The recorded full-suite result for the pool/schema checkpoint was **454 tests passed, 1,611 assertions, zero failures**, in 32.24 seconds.
- That full-suite result predates the latest earnings-weight management action. It does not verify the new action.
- Delivery confirmation and its browser workflow had also been reported working in the preceding delivery milestone. Preserve that work.
- Do not rerun the full suite by default. Use targeted tests for the next implementation slice and run the full suite only when the scope or risk justifies it.

### 4. Source-of-truth caution

The pool action currently uses the persisted order total as its source basis and also records the quotation total in the snapshot. The business rule refers to the final approved quotation amount applicable to the order. Before treating the calculation as definitively correct, inspect the order/quotation acceptance and revision flow and verify whether the persisted order total is guaranteed to match the applicable approved quotation amount. Resolve any mismatch explicitly; do not silently assume they are interchangeable.

The allocation schema and weight action are groundwork, not a complete wallet. No contribution-weight values should be seeded from the unapproved example weights. No final allocation, Finance finalization, staff wallet ledger, adjustment/reversal flow or exception approval flow should be considered complete merely because the supporting schema exists.

### 5. Outstanding work — next steps in order

1. **Test weight management.**
   - Inspect `app/Models/User.php`, `app/Models/Permission.php`, `database/factories/PermissionFactory.php`, the earnings weight/audit models and existing RBAC feature-test conventions.
   - Add a focused test file for `UpdateEarningsActivityWeight`.
   - Cover authorized creation, update with preserved audit history, denied/inactive actors, and invalid points or missing/too-short reasons.
   - Run only that test file; fix any failures before proceeding.

2. **Record contributions safely.**
   - Implement a dedicated earnings action for adding a contribution to a pending pool.
   - Enforce permissions and eligibility; verify activity weights are configured and enabled.
   - Support traceable workflow-derived and authorized manual contributions.
   - Record activity time, staff active status, source reference and manual-assignment actor/reason.
   - Prevent duplicate contributions where the same source activity is submitted twice.
   - Add focused tests before continuing.

3. **Resolve the pool source amount.**
   - Inspect quotation approval/revision and order creation/acceptance logic.
   - Establish the exact quotation version and amount applicable to an order.
   - Ensure the snapshot can reproduce the calculation and that later quotation changes do not silently alter an existing pool.

4. **Implement deterministic allocation.**
   - Allocate the single pool using the configured contribution points, with explicit rounding and remainder handling.
   - Apply the super-admin oversight rule without double-counting unrelated work.
   - Enforce the active-at-activity and active-at-finalization rules.
   - Hold the pool for audited exception handling when there are no eligible recipients.
   - Add focused tests for zero/missing weights, rounding, ineligible staff, duplicate sources and the no-eligible-staff case.

5. **Implement Finance review and finalization.**
   - Inspect the existing payment, reconciliation and authorization flows first.
   - Require verified full payment and reconciliation before finalization.
   - Ensure only an authorized active Finance user can perform the operation.
   - Make finalization transactional and safe against concurrent attempts or repeated requests.
   - Persist immutable allocation/ledger records and the applicable source snapshot.

6. **Implement staff wallet ledger and corrections.**
   - Expose traceable earnings entries and totals derived from ledger records.
   - Prevent direct balance editing and silent changes to finalized records.
   - Add audited adjustment/reversal handling for refunds, disputes and corrections; do not create automatic negative balances or forced repayment.

7. **Verify, log and commit deliberately.**
   - Run focused tests for each slice, plus the full suite at an appropriate integration checkpoint.
   - Perform browser verification for any UI or workflow added.
   - Record actual results in this log, separating implemented work from verified behavior.
   - Inspect `git status` and the diff before staging. Preserve unrelated work and do not commit or reset changes without reviewing their scope.

### 6. How to resume in the next session

Start in `~/Desktop/oneyard-outfitters-github`. Read this checkpoint and the latest surrounding entries in `docs/PRODUCTION_LOG.md`; inspect `git status --short` before editing. Continue with **Step 1: focused tests for `UpdateEarningsActivityWeight`**. Use the existing RBAC patterns, make only the necessary targeted edits, and run only the new test file. Do not restart the wallet design, recreate existing migrations/models, assume the full-suite result covers the latest action, or move on to contribution allocation until the weight-action tests pass.


---

## 2026-10-14 — Earnings Weight Management: Focused Tests VERIFIED

**Type:** TEST
**Status:** COMPLETED (RbacTest expectation still open)

### Verified (user-run output)
- `php artisan test tests/Feature/Earnings/UpdateEarningsActivityWeightTest.php`: 11 passed / 56 assertions / 0 failed.
- Covered: authorized create with audit record; update preserving audit history; disabling a weight; denial without `earnings.weights.manage`; denial of an inactive actor with the permission; invalid points (negative, non-numeric, more than 4 decimals, above maximum, empty); zero points accepted; missing, too-short and whitespace-only reason; invalid activity key. Nothing is written on a rejected call.
- Two test-harness defects were fixed along the way (unsupported `@dataProvider` annotation; duplicate permission rows from creating the manager repeatedly). No application code changed.

### Open
- `tests/Feature/RbacTest.php` "rbac seeder creates expected permissions" fails (65 found, 64 expected) because `earnings.weights.manage` was added to RbacSeeder. Stale test expectation, not an application bug. Not yet fixed.
- Full suite not rerun since the earnings groundwork was added.
- Pool source amount (order total vs approved quotation version) remains unresolved.

### Next
Fix the RbacTest expectation, then Step 2: contribution-recording action with focused tests.

---

## 2026-10-14 — Earnings Foundation: RbacTest Fixed; Combined Regression VERIFIED

**Type:** TEST / FIX
**Status:** COMPLETED / VERIFIED

### Verified (user-run output)
- `php artisan test tests/Feature/RbacTest.php tests/Feature/Earnings tests/Feature/DeliveryTest.php`: 31 passed / 206 assertions / 0 failed.
- RbacTest expectation now includes `earnings.weights.manage` (65 permissions). Stale test fixed; seeder unchanged.
- DeliveryTest (5 tests) green with pool-creation assertions.

### Git state (user-run output)
- Earnings work is UNCOMMITTED: Order.php, RbacSeeder.php, DeliveryTest.php, RbacTest.php modified; app/Actions/Earnings, 4 earnings models, 2 earnings migrations and tests/Feature/Earnings untracked.
- Full suite not rerun since the earnings groundwork. No commit until the full suite is green.

### Next
Step 2: contribution-recording action (design presented for approval).

### 2026-10-14 — Earnings Step 2: Contribution Recording — IMPLEMENTED (not yet verified)
- Approved design: one contribution per (pool, staff, activity); points snapshot from an enabled weight; manual needs earnings.contributions.assign + reason (>= 10 chars) + active actor; workflow is system-recorded and idempotent; pending pools only; active staff only; activity_at not future and not after delivery; pool row locked.
- Added: migration 2026_10_14_160000 (unique key), RecordOrderEarningsContribution action, permission earnings.contributions.assign (RbacSeeder, RbacTest expectation now 66).
- Pending: migrate, RbacTest run, focused tests for the action (fixtures to follow DeliveryTest order setup).

### 2026-10-14 — Earnings Step 2: Contribution Recording — Focused Tests VERIFIED
- `php artisan test tests/Feature/Earnings/RecordOrderEarningsContributionTest.php`: 19 passed / 50 assertions / 0 failed.
- `php artisan test tests/Feature/RbacTest.php`: 15 passed / 126 assertions (66 permissions incl. earnings.contributions.assign). RbacSeeder re-run locally.
- Covered: manual and workflow recording; points snapshot unaffected by later weight changes; workflow idempotent; manual duplicate and manual-over-workflow rejected; denial without permission, without actor, inactive actor; inactive staff; missing/disabled weight; non-pending pool; future and post-delivery activity time; short/blank reason; missing source reference; unsupported source type (oversight reserved for Step 4). Nothing written on any rejection.
- Dev DB migration state for 2026_10_14_160000 (unique key) not confirmed in output; check `php artisan migrate:status`.
- Not done: derivation of workflow contributions from existing order records (Step 2B), oversight points, allocation, finalization, ledger. Full suite not rerun since the earnings groundwork; earnings work still uncommitted.

### Next
Run full suite, commit checkpoint; then Step 3 (pool source amount: order total vs approved quotation).

### 2026-10-14 — Earnings Step 3: Pool Source Amount RESOLVED; Integer Rounding (pending test run)
- Decision (user-confirmed): order.total cannot change after fulfilment. Basis for the pool is order.total, a snapshot of the accepted quotation copied at fulfilment (FulfillVerifiedQuotationPayment). QuotationPolicy allows quotation edits only in draft; a revision is a new quotation with its own order and pool. No quotation version field needed; quotation_id and quotation_number identify the version.
- Change: CreateOrderEarningsPool computes the 5% pool in integer cents (intdiv($sourceCents * 5 + 50, 100)) instead of a float multiply. New tests/Feature/Earnings/CreateOrderEarningsPoolTest.php (5 tests).
- Mismatch flag between order.total and quotation.total considered and dropped as unnecessary; the pool snapshot already stores both totals.
- Pending: test results; full suite; checkpoint commit.

### 2026-10-14 — Earnings Step 4: Allocation Calculation — IMPLEMENTED (not yet verified)
- User-approved rules: staff sharing one activity split its points equally; super-admin oversight via one configured `management_oversight` weight, split equally among active super-admins (no oversight if weight missing/disabled or no active super-admin); largest-remainder cent rounding by staff member, ties to lowest user id; pool held if any contributor is inactive; pool held if no contributions (oversight alone does not qualify).
- Added CalculateOrderEarningsAllocation: read-only, integer arithmetic (points x 10000, group sizes via LCM), returns verdict allocatable|held with reasons (no_contributions, inactive_contributors, zero_points) and per-staff amounts, weights and breakdown. Rejects finalized pools; throws instead of overflowing integers. Writes nothing.
- Persisting `held` status, oversight contribution rows and ledger entries is deferred to Step 5 (finance finalization).
- New tests/Feature/Earnings/CalculateOrderEarningsAllocationTest.php (18 tests). Pending run.
- Still open from earlier: full suite and checkpoint commit (earnings work uncommitted).

### 2026-10-14 — Earnings Step 4: Allocation Calculation — Focused Tests VERIFIED
- `php artisan test tests/Feature/Earnings/CalculateOrderEarningsAllocationTest.php`: 18 passed / 54 assertions / 0 failed.
- Covered: single contributor; proportional split with exact sum (3333.33 / 1666.67); equal split within a shared activity; accumulation across activities; oversight for super-admin; oversight split among active super-admins; inactive super-admin excluded; missing/disabled oversight weight; super-admin who also contributed aggregated once; held verdicts (no contributions, inactive contributor, zero points); lowest-user-id tie-break (4.77 then six at 4.76); sums equal pool across several amounts; zero-value pool; determinism and no writes; finalized pool rejected; held pool recalculable.
- Full suite not rerun since the earnings groundwork; earnings work still uncommitted.

### Next
Full suite, checkpoint commit, then Step 5 design (finance finalization) for approval.

### 2026-10-14 — Earnings Steps 1-4: Full Suite VERIFIED; Checkpoint Commit
- `php artisan test`: 507 passed / 1792 assertions / 0 failed (user-run).
- git status before commit showed only the Step 3/4 files pending, so the earlier earnings groundwork (pool, weights, contribution recording and their tests) had already been committed; that commit was not logged (inferred from git status).
- Committed: integer pool rounding, CalculateOrderEarningsAllocation and its tests, CreateOrderEarningsPoolTest, log.

### Next
Step 5 design (finance finalization) presented for approval.

### 2026-10-14 — Earnings Step 5: Finance Finalization — IMPLEMENTED (not yet verified)
- User-approved design: payment gate = order delivered and completed quotation payments cover order.total within one cent (same rule as DeliveryPolicy::confirm, in integer cents); new permission earnings.pools.finalize for finance role and super-admin only; oversight stored in allocation rows and finalization snapshot, not in contributions; contribution correction (void with reason) deferred as a logged gap, to be built after the ledger; finance may finalize a pool they earn from (flagged in the snapshot); a held pool may be re-finalized once resolved.
- Added: migration 2026_10_14_170000 (order_earnings_allocations; finalized_by, finalized_at, finalization_snapshot, hold_reasons, held_at on order_earnings_pools); OrderEarningsAllocation model (append-only: update/delete throw); FinalizeOrderEarningsPool action (locked, transactional; persists `held` with reasons or writes allocations, snapshot and `finalized`; rejects repeats); pool model fillable/casts/relations; permission seeded and given to finance; RbacTest expectation 67.
- Pending: migrate, RbacTest run, FinalizeOrderEarningsPoolTest (fixtures need PaymentFactory / quotation_recipients structure). Follow-up: paid-total rule now duplicated (DeliveryPolicy, orders/show, this action); extract shared helper later. Unconfirmed: git log for the Step 3/4 checkpoint commit.

### 2026-10-14 — Earnings Step 5: Finance Finalization — Focused Tests VERIFIED
- `php artisan test tests/Feature/Earnings/FinalizeOrderEarningsPoolTest.php`: 14 passed / 43 assertions / 0 failed (user-run).
- Covered: allocations created and summing to the pool (3333.33 / 1666.67); finalization snapshot (previous status, payment check, payment ids, beneficiary flag); finalizer who is a beneficiary flagged; denial without permission and for an inactive actor; repeat finalization rejected; order must be delivered; underpaid order rejected; non-completed payments ignored; payment within one cent accepted; held when no contributions or an inactive contributor, with reasons persisted; held pool re-finalizable once resolved; allocations immutable (update and delete throw).
- Fix during review: snapshot `previous_status` now read from the locked row.
- Test finding: `PaymentFactory` is unusable. It calls `Quotation::factory()` and `database/factories/QuotationFactory.php` does not exist. The test creates `QuotationRecipient` and `Payment` rows directly.
- Not covered: concurrent finalization (row lock present, untested); no HTTP/UI entry point for finalization yet.
- Full suite not yet rerun for Step 5. Step 5 is uncommitted.
- Next: full suite, checkpoint commit, then Step 6 design (wallet ledger).

### 2026-10-14 — Earnings Step 5: Full Suite VERIFIED; Checkpoint Commit
- `php artisan test`: 521 passed / 1835 assertions / 0 failed (user-run). 507 + 14 FinalizeOrderEarningsPoolTest.
- Committing Step 5: FinalizeOrderEarningsPool, OrderEarningsAllocation, migration 2026_10_14_170000, pool model, permission earnings.pools.finalize, tests.
- Next: Step 6 design (wallet ledger, adjustments/reversals) for approval.

### 2026-10-14 — Earnings Step 6A: Wallet Ledger Credits — VERIFIED (focused)
- Approved design: earnings available immediately; adjustments restricted to finance and super-admin; backend first, wallet UI as Step 6B-UI.
- Added migration 2026_10_14_180000 (staff_wallet_entries; unique keys on order_earnings_allocation_id and reverses_entry_id) and append-only StaffWalletEntry (balanceFor derives the balance from entries).
- FinalizeOrderEarningsPool now writes one `earning` entry per allocation inside the finalization transaction.
- `php artisan test tests/Feature/Earnings/FinalizeOrderEarningsPoolTest.php`: 18 passed / 57 assertions (14 existing + 4 new: one entry per allocation, held credits nothing, repeat rejected credits once, entries immutable).
- Step 5 commit c8ca49c pushed to origin. Step 6A uncommitted. Full suite not rerun since 6A.
- Not covered: backfill for pools finalized before 6A (none expected in dev data; unconfirmed).
- Next: 6B adjustments and reversals.

### 2026-10-14 — Earnings Step 6B: Adjustments and Reversals — VERIFIED (focused)
- Added AdjustStaffWallet (adjust, reverse) and permission earnings.adjustments.create (RbacSeeder; finance explicitly, super-admin automatically; RbacTest expectation 68).
- `php artisan test tests/Feature/Earnings/AdjustStaffWalletTest.php`: 11 passed / 33 assertions (user-run).
- Rules verified: active actor with permission; reason 10-1000 chars; adjustments signed, non-zero, max 2 decimals, may take the balance below zero (no forced repayment); only `earning` entries reversible, once only, equal and opposite entry linked to the original; original never modified.
- Not covered: concurrent reversal (lock present, untested; DB unique key on reverses_entry_id is the backstop); no HTTP/UI entry point.
- Step 6A and 6B uncommitted until full suite is green.
- Next: full suite, commit, then Step 6B-UI (My Wallet page, finalization and adjustment entry points) design.

### 2026-10-15 — Earnings Step 6B-UI: Design APPROVED
- Units, each tested before the next: (1) My Wallet, read-only; (2) finance pools screen with finalize from the pool detail page; (3) finance adjustments and reversals with a per-staff view.
- Rules: My Wallet is scoped to the logged-in user and takes no user id from the request. Staff see order number and their own amount only. Pools screen and finalize need earnings.pools.finalize. Adjustments and reversals need earnings.adjustments.create. No all-wallets report.
- Out of scope: payouts, contribution assignment UI, contribution void, Step 2B, commission.
- Nothing implemented yet.
- Steps 6A/6B committed and pushed: 136fff9 (user-run git log). Working tree clean apart from this log.
- Dev DB check (user-run): 0 finalized pools, 0 wallet entries. No backfill needed.

### 2026-10-15 — Earnings Step 6B-UI Unit 1: My Wallet — IMPLEMENTED; focused tests VERIFIED
- Added route wallet.index (auth + active), WalletController (scoped to the logged-in user; no user id accepted), resources/views/wallet/index.blade.php, My Wallet link in desktop and mobile nav (all active staff).
- `php artisan test tests/Feature/Earnings/MyWalletTest.php`: 7 passed / 21 assertions (user-run, before the nav test). 8th test (nav link) added; result pending.
- Covered: guest and inactive redirect; own balance and entries; other staff entries never shown; request user_id ignored; empty state; negative balance recovery note and sign formatting.
- Not covered: order-number column (needs an order fixture); browser verification pending.
- Incident: pasting terminal output back into the shell created a stray zero-byte file `user,` in the project root, removed with rm. No code impact.
- Full suite: pending.
- Next: browser-verify My Wallet, then Unit 2 (finance pools screen).

### 2026-10-15 — Earnings Unit 2 DESIGN APPROVED (2A read-only, 2B actions)
- Approved: new permission earnings.pools.view (finance, super-admin; not admin); contribution void pulled into 2B (pending/held pools, reason, kept in history); Step 2B workflow suggestions after the screen.
- Finding: earnings.contributions.assign and earnings.weights.manage are held by no role except super-admin. Finance to receive contributions.assign in 2B.
- 2A: policy, list, pool detail (read-only with allocation preview), nav link.

### 2026-10-15 — Earnings Unit 2A: Results Reported; PRIORITY CHANGE — Workflow-Derived Contributors
- Unit 2A (permission earnings.pools.view, policy, list, read-only pool detail, nav link): user reports the tests are all green. Per-file counts and the full-suite total were not pasted, so they are not recorded here. Not yet committed.
- Gap found by user: the earnings system allocates only to staff with recorded contributions, so people who actually worked on the order can be missed.
- Required contributors, derived from authoritative order workflow records wherever possible:
  - Order coordinator: the staff member(s) assigned to coordinate the order.
  - Quality control: the staff member(s) who handled the order's QC inspections.
  - Delivery: the staff member(s) who marked the delivery.
  - Procurement: every eligible staff member who contributed to procuring that order's items.
  - Other contributors: only where a defined, auditable activity qualifies them.
- Principle: manual assignment is an audited exception, not the main source of truth.
- Two separate problems: (1) identify the correct staff and the records that prove participation; (2) apply the approved activity weights and allocation rules. Only (1) is in scope now. Weights and allocation are unchanged.
- Supersedes the earlier ordering: Step 2B (derive contributions from workflow records) now comes before the detail-page actions (add contribution, void, finalize). Those remain planned.
- Open design points, to resolve against the real schema before any code:
  - Which records count as proof for each activity (coordinator assignment history vs current assignment only; QC inspections by inspector; delivery confirmed_by; accepted and delivery-confirmed procurement offers vs accepted only).
  - Whether a reassigned (ended) coordinator still qualifies.
  - When derivation runs (at delivery, on demand by finance, or both) and how it stays idempotent via source_reference.
  - How staff who are inactive now are treated (current rule: an inactive contributor holds the pool).
  - Which activity_keys exist in earnings_activity_weights today.
- Status: PLAN LOGGED. No code changed.

### 2026-10-15 — Step 2B: Derivation Rules APPROVED
- Approved: coordinators from full assignment history (ended included); QC inspected_by and approved_by on completed inspections of any result; delivery created_by AND confirmed_by; procurement offers accepted/delivered with delivered_at set and delivered_quantity > 0, credited to offer user_id. Inactive staff are skipped and reported.
- Weights adopted by user delegation ("use appropriate values"), taken from the draft schedule: order_coordination 3, procurement 2, delivery 2, production_execution 2, quality_control 1, management_oversight 1. Changeable only through the audited weight action, prospectively.
- Finding: RecordOrderEarningsContribution rejected non-pending pools, so a held pool (e.g. no contributions) could never receive contributions. Changed to reject finalized pools only.
- Known gap: production floor staff cannot be derived (no executor recorded); manual exception.
- Implementing: DeriveOrderEarningsContributions, fail-safe call from the delivered hook, tests. Procurement derivation tests and weight seeding pending schema.

### 2026-10-15 — Earnings Unit 2A + Step 2B Derivation: IMPLEMENTED; suite result below
- Added: earnings.pools.view permission, OrderEarningsPoolPolicy, EarningsPoolController, list and read-only detail views, Earnings nav link (desktop and mobile), EarningsPoolScreenTest.
- Added: DeriveOrderEarningsContributions (coordinators from full assignment history; QC inspected_by/approved_by on completed inspections; delivery created_by/confirmed_by; procurement offers accepted/delivered with delivered_at and delivered_quantity > 0), fail-safe call from the Order delivered hook, DeriveOrderEarningsContributionsTest (13 tests).
- Rule change: RecordOrderEarningsContribution now rejects finalized pools only, so held pools can receive contributions. test_non_pending_pools_are_rejected replaced by test_finalized_pools_are_rejected and test_held_pools_accept_contributions.
- Earnings folder plus DeliveryTest before the test fix: 115 passed, 1 failed (the superseded test). Full suite result: record from the next run.
- Pending: seed the six weights (production_execution 2, order_coordination 3, procurement 2, delivery 2, quality_control 1, management_oversight 1) via the audited action; procurement derivation tests; pool detail actions (refresh from workflow, add contribution, void, finalize); cosmetic source_reference naming (deliveries becomes "deliverie").

### 2026-10-15 — Step 2B: Derivation VERIFIED; Weights Seeded
- `php artisan test tests/Feature/Earnings/DeriveOrderEarningsContributionsTest.php`: 18 passed / 44 assertions (user-run). Includes 5 procurement tests and the delivered-hook test.
- Added `earnings:seed-weights` (idempotent; audited action; existing weights untouched). The first run failed because app/Console/Commands did not exist, since the file creation step was not run; recreated.
- source_reference uses singular table names (confirmed applied).
- Weights seeded in the dev database: order_coordination 3, procurement 2, delivery 2, production_execution 2, quality_control 1, management_oversight 1 (confirm against the tinker output).
- Full suite: <paste totals>.
- Deployment checklist: run `php artisan earnings:seed-weights` on every other environment, or derivation skips everyone with "no enabled weight".
- Next: pool detail actions (Refresh from workflow with skip report, add contribution, void, finalize), then reversal.

### 2026-10-15 — Pool Detail Actions Pass 1 (Refresh from workflow): APPROVED, implementing
- Approved: earnings.contributions.assign granted to finance (permission total unchanged); report is flash-only.
- Git incident: `git commit` found nothing to add because earlier commits already held the screen/derivation files, but WalletController and resources/views/wallet were untracked while committed code references them. Push prompted for credentials (stored credential missing). Resolution pending user output.

### 2026-10-15 — Pool Detail Pass 1: Refresh from workflow VERIFIED (focused)
- Added: deriveContributions policy rule (active user, earnings.contributions.assign, non-finalized pool), POST earnings/pools/{pool}/refresh-contributions, Refresh button, flash skip report by name and reason; finance now holds earnings.contributions.assign.
- `php artisan test tests/Feature/Earnings/RefreshPoolContributionsTest.php`: 6 passed / 25 assertions (user-run). RbacTest and EarningsPoolScreenTest green in the preceding run.
- Test fixture fix: finance user cached, since permission slugs are unique.
- Full suite: <paste totals>.
- Next: pass 2 (add contribution, finalize with plain error messages), then void design for approval.

### 2026-10-15 — Pool Detail Pass 1 VERIFIED; Pool 1 Refreshed
- `php artisan test`: 577 passed / 2010 assertions / 0 failed (user-run).
- Commits: 2e997d0 (My Wallet controller and view), c006ff8 (refresh contributions from workflow). Both unpushed; origin is at b1763b5. Push blocked by missing stored credential.
- Pool 1 (order 5) was empty because it predates the derivation hook. Refresh from workflow filled it: 5 contributions (user 2: coordination 3, QC 1, delivery 2, procurement 2; user 1 super-admin: delivery 2). Preview 6084.17 / 1738.33 = 7822.50 pool, consistent with equal delivery split plus oversight. Users 1 and 2 may be one person with two accounts (data matter for the owner).
- Pass 2 (add contribution, finalize) in progress. Void design to follow.

### 2026-10-15 — Pool Detail Pass 2 (Add contribution, Finalize): IMPLEMENTED; focused tests pending confirmation
- Added: assignContribution and finalize policy rules; storeContribution and finalize controller actions; routes earnings.pools.contributions.store and earnings.pools.finalize; modals with reopen-on-error; resources/js/earnings/pool.js; PoolActionsTest (10 tests).
- Earnings folder run (user-run): 133 passed / 456 assertions. The PoolActionsTest lines were cut off by the output tail, so its 10 tests are not individually confirmed. Vite build result not confirmed.
- Pending: browser verification (modals, validation reopen, finalize refusal on unpaid order); commit; push (credential unresolved; 2e997d0 and c006ff8 unpushed).

### 2026-10-15 — Contribution Void: DESIGN APPROVED
- User reports full suite green after pass 2 (totals not pasted, so not recorded). Pass 2 commit status: user to confirm.
- Approved: voiding reuses earnings.contributions.assign; void is final (Refresh from workflow does not recreate voided rows; skip report says voided); closed on finalized pools (corrections use reversals).
- Design: add voided_at, voided_by, void_reason and is_active_slot (1 while active, NULL when voided) to order_earnings_contributions; unique key becomes (pool, user, activity, is_active_slot); backfill is_active_slot = 1. Calculator, recorder duplicate check, derivation and preview ignore voided rows. Void button with reason modal (min 10 chars) on pending and held pools; voided rows shown struck through.
- Not implemented yet.

### 2026-10-15 — Contribution Void: IMPLEMENTED; VERIFIED (focused)
- Added migration 2026_10_15_100000 (voided_at, voided_by, void_reason, is_active_slot; new unique key on pool/user/activity/is_active_slot added before the old one is dropped), OrderEarningsContribution::active() scope, VoidOrderEarningsContribution, voidContribution policy rule and controller action, route earnings.pools.contributions.void, void modal and struck-through rows, VoidContributionTest (7 tests).
- Calculator, recorder duplicate check and pool list count now ignore voided rows. Derivation skips a voided workflow contribution and reports "voided by finance" (a void is final).
- Earnings folder run: 139 passed / 484 assertions, 1 failure caused by a test fixture reusing a unique permission slug; fixed in the test only.
- `php artisan migrate` ran on dev without error (output showed none). Vite build passed.
- Full suite: <paste totals>.
- Pending: browser verification of Add contribution, Void and Finalize modals on /earnings/pools/1 (Finalize is irreversible; do it deliberately); push blocked by credentials; unpushed commits 2e997d0, c006ff8, and pass 2 and void commits.

### 2026-10-15 — SCOPE CHANGE: Procurement Commission Credited to Staff Wallet
- Requested: when an accepted procurement offer's delivery is confirmed by an admin, credit the offering staff member's wallet with delivered quantity x the procurement's commission_per_unit (set at procurement creation). Example: commission 100, 20 units supplied = 2,000 credited.
- Trigger is offer delivery confirmation, NOT pool finalization. Independent of the earnings pool.
- Supersedes the deferred item "commission crediting".
- Open design points: quantity basis (delivered vs offered), who may confirm (admin only vs coordinator), snapshot of the rate, new ledger entry type and unique key per offer, reversal path, independent (no-order) procurements, backfill of offers already confirmed, relationship to the procurement earnings-pool points.
- Status: DESIGN PRESENTED, awaiting approval. No code changed.

### 2026-10-15 — Procurement Commission: DESIGN APPROVED
- Approved: quantity = delivered_quantity recorded at confirmation; credit fires whenever confirmation happens (not only admin); staff earn both commission now and procurement pool points at finalization; backfill of already-confirmed offers through a deliberate one-off command with dry-run; inactive staff are credited anyway.
- Design: ledger type `commission`; staff_wallet_entries.procurement_offer_id (nullable, unique) prevents double credit; amount = delivered_quantity x commission_per_unit in integer cents, rounded half up; zero commission writes nothing; reason stores the snapshot (quantity, rate, item, offer id); AdjustStaffWallet::reverse extended to commission entries; credit created inside the confirmation transaction.
- Implementing: migration, CreateProcurementCommission, backfill command, tests. Controller hook pending sight of ProcurementOfferController lines ~215-290.

### 2026-10-15 — Procurement Commission: VERIFIED (focused)
- `php artisan test tests/Feature/ProcurementOfferTest.php tests/Feature/Earnings`: 203 passed / 712 assertions (user-run). Includes 9 ProcurementCommissionTest tests and 5 new route tests.
- Migration 2026_10_15_120000 ran on dev (batch 39); 2026_10_15_100000 (void columns) batch 38.
- Backfill dry-run (user-run): would credit offer #12 (user 2, delivered 21.00). Real run pending amount check; wallet entries cannot be edited or deleted.
- Git (user-run): c902272 "Earnings: void contributions" is HEAD. Pass 2 (add contribution, finalize) appears to be inside it (inferred, no separate commit). Unpushed: 2e997d0, c006ff8, c902272; origin at b1763b5.
- Commission work is uncommitted. Full suite not rerun since commission.

### 2026-10-15 — QUEUE: Unit 3 now; Delivery Activation WhatsApp channel next
- Order of work: (1) Unit 3 finance adjustments/reversals screen, (2) Delivery activation link via WhatsApp in addition to email.
- Delivery WhatsApp: design from 2026-10-11 still awaiting approval (new job reusing SendWhatsAppTemplate, number normalizer, template delivery_activation_invitation, recipients migration, selection filter email OR whatsapp). Blocked live by Meta template approval and public APP_URL.

### 2026-10-15 — Unit 3 APPROVED; SCOPE CHANGE: Staff Payout Account and Withdrawals
- Unit 3 approved as recommended: earnings.wallets.view (finance, super-admin); adjusting one's own wallet blocked; inactive staff with balances listed and labelled.
- Requested: staff set up a payout (withdrawal) account and apply for withdrawal; admin staff confirm and send it.
- Supersedes the out-of-scope and open items "withdrawals/payouts". Unit 3 code is held until the withdrawal design fixes the meaning of balance.
- Then queued: delivery activation link via WhatsApp.
- Status: DESIGN PRESENTED, awaiting approval. No code changed.

### 2026-10-15 — Withdrawals DESIGN APPROVED (as recommended)
- Approved: manual transfer first (admin records payment reference; Paystack Transfers later); approve and pay are separate steps; minimum withdrawal NGN 1,000 and 24h wait after payout account change (user delegated; adjustable); approvers admin, finance, super-admin via earnings.withdrawals.manage; nobody approves or pays their own request; email notifications to staff; commission and pool earnings count equally; ledger entry type `withdrawal` (negative) written only when marked paid; available balance = ledger balance minus open requests.
- Deployment note: encrypted account numbers depend on APP_KEY.
- Build order: Unit 3 (finance wallets screen), 4A payout account, 4B staff requests, 4C admin approve/reject/pay. Then Delivery WhatsApp.
- Unit 3 implementing now.

### 2026-10-15 — Unit 3 Staff Wallets Screen: IMPLEMENTED; focused tests VERIFIED
- Added earnings.wallets.view (finance, super-admin), StaffWalletEntryPolicy, StaffWalletAdminController, routes earnings.wallets.{index,show,adjust,reverse}, list and per-staff views (inactive holders labelled, reversed entries marked), adjust and reverse modals, nav link (Earnings now highlights on pools only), StaffWalletAdminTest (9 tests).
- AdjustStaffWallet now refuses adjusting or reversing the actor's own wallet.
- `php artisan test tests/Feature/RbacTest.php tests/Feature/Earnings tests/Feature/ProcurementOfferTest.php`: 227 passed / 890 assertions (user-run). Vite build passed; RbacSeeder re-run.
- Pending: full suite, browser verification (list, modals, own wallet shows no buttons), commit, push (credentials unresolved), commission commit status unconfirmed.
- Next: 4A payout account setup.

### 2026-10-15 — Unit 3 + Commission: Full Suite VERIFIED; Commits
- `php artisan test`: 617 passed / 2194 assertions / 0 failed (user-run). Unit 3 edits confirmed applied (grep counts).
- git status (user-run) showed the commission commit had never been made: commission and Unit 3 files were both uncommitted; HEAD c902272. Committing in two parts: commission, then Unit 3 (shared files AdjustStaffWallet.php and StaffWalletEntry.php go in the commission commit).
- Pending: browser verification of Unit 3; push (credentials unresolved; c902272, c006ff8, 2e997d0 and the two new commits unpushed).

### 2026-10-15 — Commits confirmed; 4A Payout Account: implementing
- Git (user-run): 3443f38 (commission) and c88aa4a (Unit 3 wallets screen) committed, tree clean. Unpushed: c006ff8, c902272, 3443f38, c88aa4a, 2e997d0 (origin at b1763b5). APP_KEY present in .env.
- 4A: staff_payout_accounts (account_number encrypted cast, last_four, is_active, usable_from = created + 24h), history kept on change, fixed bank list in config/banks.php (codes to be verified against Paystack), NUBAN 10 digits, page at /wallet/payout-account scoped to logged-in user.
- Deployment note: encrypted account numbers depend on APP_KEY never changing.

### 2026-10-15 — 4B Withdrawal Requests: DESIGN APPROVED, implementing
- Approved: one open request (requested or approved) per staff member at a time; no maximum beyond available balance; minimum NGN 1,000; payout account must be active and past usable_from; available = ledger balance minus open requests, checked with the user row locked; staff may cancel only while status is requested.
- 4A full-suite, commit and My Wallet link check not confirmed by user output at this point.
- Ledger `withdrawal` entry is written only at payment (4C).

### 2026-10-15 — CHANGE: Withdrawal requests require a 6-digit OTP; one request per day
- Requested: before a withdrawal can be registered, a 6-digit OTP is sent to the staff member's email and WhatsApp, expires in 10 minutes, and the request is registered only after the correct code is entered. Limit: one withdrawal request per day.
- Amends the approved 4B design (4B code is implemented and uncommitted; OTP step is added before registration).
- 4A/4B state: full suite 636 passed / 2287 assertions (user-run); uncommitted; browser checks not done.
- Status: DESIGN PRESENTED, awaiting approval. No code changed.

### 2026-10-15 — WhatsApp: user reports the Meta template has been created
- User states the template used is created on Meta. Name, category (utility vs authentication), language and approval status not provided; a live send has not been verified.
- Finding: no app/Jobs/SendWhatsAppTemplate.php exists; sender location still to be found. App timezone is UTC, so "one withdrawal per day" must be computed in Africa/Lagos explicitly.
- OTP design decisions (channels, day definition, failed-mail diagnosis) still unanswered.

### 2026-10-15 — Withdrawal OTP: Inspection Findings
- Correction: the WhatsApp sender is app/Actions/WhatsApp/SendWhatsAppTemplate.php (earlier note said none existed). Four jobs wrap it (offer accepted, order approved, quotation sent, staff onboarding). config/services.php has a templates map; OTP needs a new `withdrawal_otp` key and an authentication-category Meta template (not yet created).
- git status: 4A/4B files untracked/modified, uncommitted (suite 636 green).
- queue:failed, 11 newest: 9 WhatsApp jobs (2026-10-14; consistent with logged Meta template/credential issues, inferred), 2 mail jobs (StaffOnboardingInvitation, DeliveryActivationInvitation); mail failure cause not yet read.
- Next: read 4B action/controller/model/view/tests, then build OTP.

### 2026-10-15 — Withdrawal OTP Stage A (backend): IMPLEMENTED (not yet verified)
- Added withdrawal_otps (migration 2026_10_15_160000), WithdrawalOtp model, WithdrawalOtpCode mailable (not queued) and view, IssueWithdrawalOtp, ConfirmWithdrawalOtp, config key services.whatsapp.templates.withdrawal_otp (env WHATSAPP_TEMPLATE_WITHDRAWAL_OTP, default withdrawal_otp_v1).
- RequestStaffWithdrawal refactored: parseCents(), assertEligible() shared by issue and confirm, execute() takes an expected payout account id. New rule: one request per Africa/Lagos calendar day, all statuses counted.
- OTP rules: 6 digits, hashed, 10 min expiry, 5 attempts, 60s cooldown, 3 sends per hour, new code supersedes the old, bound to user/amount/payout account. Email always; WhatsApp too when enabled and phone present; either channel suffices.
- WhatsApp template is body-only (3 variables); an authentication-category template would need button support in SendWhatsAppTemplate (not built).
- Tests: WithdrawalOtpTest (16) written; results pending. Existing WithdrawalRequestTest may need updates for the daily limit.
- Known gap: the store route still bypasses the OTP until Stage B (controller, routes, UI, rewritten 4B tests).
- Mail failure cause (StaffOnboardingInvitation, DeliveryActivationInvitation) still unread.

### 2026-10-15 — Staff Withdrawal OTP and Confirmation Flow: IMPLEMENTED, TEST-VERIFIED

This entry supersedes the earlier OTP implementation notes where they describe WhatsApp delivery, pending controller/UI work, or pending focused tests.

- Withdrawal initiation now sends a six-digit OTP by **email only**. WhatsApp is not used as a withdrawal OTP channel, regardless of WhatsApp configuration or phone availability.
- OTP remains hashed, expires after 10 minutes, allows five failed attempts, enforces a 60-second resend cooldown and three sends per hour, and is bound to the staff member, amount, and payout account. Issuing a new OTP supersedes the previous pending code.
- Withdrawal registration requires the correct OTP. The one-request-per-day rule uses the Africa/Lagos calendar day and counts all withdrawal statuses.
- After a withdrawal is successfully registered, a confirmation email is attempted. Mail failure is logged and does not undo the withdrawal or invite duplicate submission.
- The withdrawal UI includes OTP entry/resend controls and a submit spinner that disables the submit button and updates its label while processing. Spinner behavior still requires browser verification.
- Registered routes verified: `wallet.withdrawals`, `wallet.withdrawals.store`, `wallet.withdrawals.confirm`, and `wallet.withdrawals.cancel`.
- Migration `2026_10_15_160000_create_withdrawal_otps_table` is applied in the current development database (batch 42).
- Verification: `WithdrawalRequestTest` — 12 passed / 81 assertions; `WithdrawalOtpTest` — 18 passed / 117 assertions. Combined: 30 passed / 198 assertions / 0 failures.
- Additional checks passed: `php artisan view:cache`, targeted PHP syntax checks, and `git diff --check`.
- The implementation remains uncommitted. Browser verification is outstanding. The temporary bypass of the payout-account 24-hour waiting period must be restored before production; do not mark this feature production-ready until that is resolved and verified.

### 2026-10-15 — Withdrawal Waiting Period Restored: TEST-VERIFIED

- Restored the payout-account usability check in `RequestStaffWithdrawal::assertEligible()`. Newly created or changed payout accounts cannot be used until their `usable_from` time; this eligibility check applies to both OTP issuance and withdrawal confirmation.
- Replaced tests that depended on the temporary bypass with coverage for the 24-hour waiting-period restriction.
- Verification: `WithdrawalRequestTest` — 12 passed / 79 assertions; `WithdrawalOtpTest` — 18 passed / 122 assertions. Combined: 30 passed / 201 assertions / 0 failures.
- Email-only OTP delivery, waiting-period rejection, and successful withdrawal after the account becomes usable are covered by the passing focused tests.
- Browser verification of the OTP interface and submit spinner remains outstanding. This checkpoint is not a claim of full browser or production verification.


### 2026-10-15 — Staff Withdrawals Management: IMPLEMENTED; TEST-VERIFIED

- Added the withdrawal management screen and routes for authorized administrators and finance staff to review requests, reject requests with a reason, and mark approved requests as paid with a payment reference.
- Access is guarded by `earnings.withdrawals.manage`; the permission is assigned to Administrator and Finance, while Super Admin receives all seeded permissions. Staff without the permission are denied access, inactive users are redirected to login, and requesters cannot approve or pay their own withdrawals.
- Approval, rejection, and payment transitions are checked transactionally with row locking. Marking a withdrawal paid creates a negative `withdrawal` wallet-ledger entry in the same transaction and prevents duplicate payment.
- Updated `RbacTest` to include the newly seeded `earnings.withdrawals.manage` permission in its expected permission list. `RbacTest`: 19 passed / 147 assertions.
- Focused verification: `WithdrawalManagementTest` — 11 passed / 53 assertions; `WithdrawalRequestTest` — 12 passed / 79 assertions; `WithdrawalOtpTest` — 18 passed / 122 assertions. Combined withdrawal tests: 41 passed / 254 assertions.
- Full `php artisan test` suite subsequently exited successfully after the RBAC expectation fix. The exact final suite totals were not captured in the supplied terminal output and are intentionally not stated here.
- `git diff --check` passed for the RBAC test correction. No commit was made as part of this checkpoint.
- Remaining verification: browser-check withdrawal management actions, the staff OTP interface and submit spinner, and the relevant navigation/access behavior. This entry does not claim production readiness.

### 2026-10-16 — Staff Withdrawal Management UI: CHECKPOINT; MODALS NOT YET WORKING

#### Objective

Improve the administrator/finance withdrawal management screen before continuing other work. The scope includes a usable review interface, working search and filters, modal-based confirmation for withdrawal actions, and recording reasons for approval and rejection.

#### Existing functionality previously implemented and test-verified

- Staff can configure a payout account and submit withdrawal requests through the OTP-protected workflow.
- Withdrawal OTP delivery is email-only. The six-digit OTP is hashed, expires after 10 minutes, allows five failed attempts, enforces resend cooldown and hourly limits, and is bound to the user, amount, and payout account.
- The one-request-per-day rule uses the Africa/Lagos calendar day and counts requests across all statuses.
- The 24-hour payout-account waiting period was restored and covered by focused tests.
- Authorized administrators, finance staff, and super administrators can access withdrawal management through `earnings.withdrawals.manage`.
- Approval, rejection, and payment transitions use transaction and row-lock protections.
- Requesters cannot approve or pay their own withdrawals.
- Rejection requires a reason. Marking an approved withdrawal as paid requires a payment reference and creates the negative wallet-ledger entry in the same transaction.
- Staff are notified by email when withdrawal status changes; email delivery failures are logged without reversing a successful state transition.
- Earlier focused tests covered `WithdrawalManagementTest`, `WithdrawalRequestTest`, and `WithdrawalOtpTest`. Those results predate the latest management UI changes and must not be treated as verification of the latest changes.

#### Latest management-screen work

- The management controller was extended with search, status filtering, requested-date filtering, and pagination that preserves query parameters.
- Search was designed to cover staff name/email, withdrawal ID/reference, bank name, account name, and payment reference.
- Summary cards and clearer status indicators were added to the Blade page.
- Inline action forms were replaced with modal-trigger buttons for approval, rejection, and payment recording.
- Approval was changed to require a reason, intended to be stored in the existing `staff_withdrawals.notes` field without a new migration.
- Rejection continues to use `reject_reason`; payment recording continues to require `payment_reference`.
- A dedicated withdrawal modal JavaScript module was added and registered through `resources/js/app.js`.
- Management tests were updated to cover approval reasons, search, status filtering, withdrawal references, and requested-date filtering.

#### Current status

- The management page has been revised, but the frontend is **NOT COMPLETE**.
- The user reports that the modals are not working properly. The modal implementation must be diagnosed and corrected before this UI can be accepted.
- The latest management-controller, approval-action, view, JavaScript, and test changes have not been confirmed by a supplied successful test run.
- Search and filter behavior has not yet been confirmed in the browser.
- The latest approval-reason persistence has not yet been confirmed by a successful test run.
- Browser verification of modal opening/closing, correct action URLs, required fields, validation errors, form submission, and payment confirmation remains outstanding.
- No claim is made that the latest frontend is verified or production-ready.

#### Remaining scope, in order

1. Diagnose and fix the withdrawal modals. Confirm that each action opens the correct modal, displays the correct request details, submits to the correct route, and closes reliably. Remove any browser alert/confirm dependency from this page.
2. Confirm approval reasons are required, validated, persisted, and displayed correctly without overwriting unrelated notes.
3. Verify rejection reasons and payment references still work through their respective modals.
4. Verify search by staff name/email, withdrawal ID, bank/account name, and payment reference.
5. Verify status and date-range filters, invalid date ranges, reset behavior, empty results, and pagination query preservation.
6. Run `WithdrawalManagementTest.php` and fix any failures.
7. Run `WithdrawalRequestTest.php` and `WithdrawalOtpTest.php` to check for regressions in the existing withdrawal workflow.
8. Run the full test suite, `php artisan view:cache`, relevant PHP syntax checks, and `git diff --check`.
9. Browser-test the complete management flow using authorized accounts, including the restriction against reviewing or paying one's own withdrawal.
10. Review the final diff, update this log with actual test results and browser-verification evidence, then commit only when explicitly approved.

#### Working rules

- Preserve existing permission checks, self-review/self-payment restrictions, transactional row locks, state-transition checks, and wallet-ledger safeguards.
- Do not weaken the payout-account waiting period or withdrawal OTP requirements to make tests pass.
- Do not mark untested behavior as verified.
- Keep unrelated uncommitted work intact.
- No commit is recorded by this checkpoint.


### 2026-10-16 — Quotation Creation Redesign and WhatsApp Link — FINDINGS (design pending)
- Submit spinner: shared module resources/js/submit-spinner.js registered in app.js and wired to the quotation create form (data-submit-spinner, data-loading-text). JS syntax and Blade compile checks passed in earlier steps; QuotationTest result and browser verification NOT reported. Status: IMPLEMENTED, not verified.
- Create page contradiction: the page shows estimated amounts from specification unit_price while items are created at zero price. CreateQuotation total = max(0, subtotal - discount + additional_charges), so discount/charges at creation are meaningless under zero-price creation. Pricing decision A/B still open (recommended B).
- WhatsApp link: SendQuotationSentWhatsApp passes the public quotation URL as the 4th body variable; SendWhatsAppTemplate builds only a body component. APP_URL is http://localhost:10000 so the link is not tappable (inferred; message not seen on a phone). Recommended fix: URL-button template quotation_sent_v2 (body 3 vars, button suffix = recipient access_token) plus sender button support. Requires production HTTPS domain and Meta approval.
- Withdrawal management UI: scripts 5-6 (results partial, controller partial response) results not reported; browser verification pending.
- Status: DESIGN ONLY for the create-page redesign and the WhatsApp button. No code changed beyond the spinner.

### 2026-10-16 — Quotation Creation: Code vs Log Discrepancy FOUND (decision pending)
- QuotationController::store() copies unit_price from the Product Specification into quotation items and computes line_total (approach A), with the flash message "using the current Product Specification prices". This contradicts the 2026-09-25/09-26 entries that logged zero-price creation (B) as verified. The change was not logged; the 10-11 entry lists the A/B decision as open.
- Create page text is inconsistent with the code: the blue box and the Quotation Details card say prices are entered after the draft is created; the estimates and subtotal shown are actually what the draft receives.
- update() supports discount and additional_charges and recalculates totals, so moving them off the create page needs no backend change under B.
- quotations.send (direct draft to sent, no recipients, no WhatsApp) still exists although the UI action was removed; decision pending.
- Earlier statement in this session that "the quotation never gets the specification price" was based on the log and was incorrect; corrected here.
- Status: DESIGN ONLY. No quotation code changed. Spinner (resources/js/submit-spinner.js) implemented, not verified.

### 2026-10-16 — Submit Spinner Extended; Quotation Send Gating — IMPLEMENTED (not yet verified)
- QuotationTest after the create-form spinner: 27 passed / 171 assertions (user-run). Browser checks not reported.
- Server rules confirmed in sendToContacts(): contact_ids required, min 1, contacts must belong to the organization and be active, every selected contact must have an email.
- Added resources/js/quotation-send.js (Send disabled until a selectable contact is ticked; hint shown; contacts without email disabled). Added isDefaultPrevented guard to submit-spinner.js. Spinner wired to quotation edit (Save Changes), add item, send to contacts, and both cancel forms.
- Pending: view cache / build / test results, browser verification (including whether Cancel has a confirmation), per-item update/remove spinner (not wired), UX redesign of create/show/edit (blocked on pricing A/B), WhatsApp URL-button template.

### 2026-10-16 — Staff Withdrawal Management UI: COMPLETED (user-reported)
**Type:** FEATURE / FIX
**Status:** COMPLETED

- User confirms the withdrawal management screen is finished, including the modals that were previously not working.
- Scope delivered: search, status and date filters, modal-based approve (with reason), reject (with reason) and mark-paid (with payment reference).
- Verification boundary: completion is user-reported. Final test totals and browser-check evidence were not supplied, so none are recorded here.
- Uncommitted work remains (withdrawal 4A/4B, OTP, management). Git push still blocked by the missing credential.

### Next
Order approval UI/UX improvement (design below, awaiting approval).


### 2026-10-16 — Order Approval UI: Contact Gating and Spinner — IMPLEMENTED (not yet verified)
- Approve and Resend panels on orders/show reuse quotation-send.js (now handles multiple forms) and submit-spinner.js: button disabled until a selectable contact is ticked; spinner on submit.
- Contacts without an email are disabled in the UI and rejected server-side (email required because recipients and Mail::to depend on it).
- Added 2 tests in OrderTest. Results and browser verification pending.

### 2026-10-16 — TROUBLESHOOT — Queue Mail/WhatsApp Failures: Mail Root Cause Confirmed
**Type:** DIAGNOSIS
**Status:** IN PROGRESS

- Mail: Mailtrap sandbox returns 550 5.7.0 "Too many emails per second" (6 failures 02:48:05-02:48:13, plus OrderApprovedInternal at 03:14:26). Provider rate limit, not an application defect. Mitigation: run queue worker with --sleep=1 and a backoff; production SMTP provider must be chosen with adequate limits.
- WhatsApp: HTTP 400 from Meta on SendOrderApprovedWhatsApp (recipient_id 8, 03:14:27, 03:14:58, 03:17:00). Error body not yet read; cause UNKNOWN.
- Failed-jobs list also holds earlier OrderCreated mail jobs from the same rate limit (inferred from identical message).
- Order approval UI (contact gating, spinner): implemented earlier today, test and browser results not yet reported.

### 2026-10-16 — Order Approval UI: Contact Gating and Spinner — VERIFIED (test level)
- User reports OrderTest and QuotationTest runs successful (totals not supplied, so none recorded). Approve and Resend panels gate the button on a selected contact with an email, use submit-spinner.js, and the server rejects contacts without email. Browser verification not reported.

### 2026-10-16 — WhatsApp Number Normalization — IMPLEMENTED (not yet verified)
- Added App\Support\WhatsAppNumber: local numbers (leading 0) converted to the organization's country dialing code; blank country defaults to Nigeria (234); unmapped country skips the send with a warning; +/00 prefixed numbers cleaned. Wired into SendOrderApprovedWhatsApp. Unit tests added; results pending.
- Pending: SendQuotationSentWhatsApp not yet wired (file not inspected). Meta allow-list limitation unchanged.

### 2026-10-16 — WhatsApp Order Approval: Template Fixed; Direct Send ACCEPTED
- Root cause of the direct-send #132001: config sent order_approved_v1; the approved Meta template is oneyard_order_approved_v1. Set WHATSAPP_TEMPLATE_ORDER_APPROVED=oneyard_order_approved_v1, config:clear, queue:restart.
- Direct send via SendWhatsAppTemplate to 2349036518913 with language `en`: ACCEPTED by Meta (user-run). Language `en_US` returns #132001, so `en` stays. Recipient is on the allow-list.
- Not yet confirmed: handset delivery; a real order approval through the queue. Earlier queue #131030 failures not explained (suspect stale worker config).
- Open: APP_URL is still http://localhost:10000, so the tracking link is unusable on phones. Other WhatsApp templates (quotation_sent, offer accepted, onboarding) not checked against Meta names.


### 2026-10-16 — Mobile Sidebar Toggle (layouts.app) — IMPLEMENTED (not yet verified)
- Cause: layouts.app had mobile menu markup but no script. Added resources/js/app-mobile-menu.js (open/close, backdrop, Escape, link click, close at >=1024px, body scroll lock), imported in app.js.
- layouts.public mobile sidebar: "OY" block replaced by images/oneyard/oneyard_favicon.png. layouts.app already used oneyard_logo.png in all three spots; left unchanged.
- Pending: npm run build and view:cache results, narrow-window browser check, then release via build-release.sh and deploy-server.sh (no migrations).

### 2026-10-16 — Mobile Sidebar Toggle (layouts.app): VERIFIED locally
- Browser verification (user-reported): hamburger opens the app sidebar and it closes as designed; public mobile sidebar shows the favicon image. Details of each close path were not itemised in the report.
- Next: release to production (no migrations).

### 2026-10-19 — Garment Classification for Product Specifications — DESIGN REVISION
- Requested: classify specifications by garment type (shirt, trouser, pinafore, overall, jumpsuit, etc.) so measurement collection asks garment-specific fields.
- Revised order: (1) garment_type on specification, snapshotted to quotation and order items; (2) per-garment measurement profiles; (3) measurement collection links.
- Open: reuse vs new field (product_type), garment list, measurement fields and unit, requirement scope.
- Status: design only, awaiting approval. No code changed.

### 2026-10-19 — Garment Classification — DECISION
- Decision: reuse existing product_type as the garment classification; change the allowed options in the front end and validation (no new field).
- Pending inspection: current product_type values and their usage, validation rules, existing data mapping, snapshot into quotation and order items.
- Excel upload security considerations recorded (file type, size, row cap, formula sanitising, rate limiting); upload vs paste-grid decision open.
- Status: design only. No code changed.

### 2026-10-19 — Measurement Collection — DECISIONS LOCKED
- product_type reused as garment classification; options changed. Required on all new specifications (and on edit of legacy rows); nullable in DB.
- Draft measurement fields approved (shirt, trouser/shorts, pinafore, overall/jumpsuit). Unit: inches, fixed.
- Excel upload approved: .xlsx/.csv only, 2 MB cap, first N rows, values only, formula-prefix sanitising, rate-limited, file parsed then deleted in finally. phpoffice/phpspreadsheet requires approval before install.
- Build order: (1) garment classification + snapshot, (2) profiles config, (3) collection links + three methods, (4) Excel upload.
- Status: design only; awaiting inspection output for Unit 1. No code changed.

### 2026-10-19 — Garment Classification — INSPECTION FINDINGS
- product_type is string(50) NOT NULL, validated in Store/UpdateProductSpecificationRequest; dev data: 6 specifications, all 'uniform'.
- product_type is not carried on quotation_items or order_items (inferred from grep: no match in item models/migrations or fulfilment action); QuotationController reads it from the specification at lines ~323/332 (purpose not yet reviewed).
- Tests (ProductSpecificationValidationTest) and ProductSpecificationFactory use 'uniform'/'other' and need updating.
- Plan: new garment option list (shirt, trouser, shorts, pinafore, overall, jumpsuit, other); legacy 'uniform' shown as unclassified until edited; add product_type to quotation/order items and snapshot; piece-unit items without garment type are not eligible for measurement links.
- git status: release.zip deleted, scripts/ untracked, log modified.
- Status: design only; awaiting file output. No code changed.
---

## Development Checkpoint — 2026-10-19
### Order Garment Measurements: Database Schema Verified

**Pipeline position:** BUILD → TEST → REVIEW → LOG  
**Current unit:** Measurement submission schema and automated schema tests  
**Status:** IMPLEMENTED; SCHEMA VERIFIED; WORKFLOW NOT YET IMPLEMENTED

#### 1. Database migration

Created and applied:

`database/migrations/2026_10_19_200000_create_measurement_submission_tables.php`

Migration status: **Ran — batch 44**.

Three tables were created and inspected against the development database:

- `measurement_submissions`
  - Belongs to an order item.
  - Tracks revision, measurement method, input source, status, submission time, review metadata, and correction reason.
  - Unique constraint on `(order_item_id, revision)`.
  - Index on `(order_item_id, status)`.
  - Order-item foreign key cascades on deletion; reviewer foreign key becomes null when the user is deleted.

- `individual_measurements`
  - Stores optional person label, JSON measurement data, notes, and position.
  - Belongs to a measurement submission.
  - Unique constraint on `(measurement_submission_id, position)`.

- `measurement_size_quantities`
  - Stores size labels and quantities for commercial-size distributions.
  - Belongs to a measurement submission.
  - Unique constraint on `(measurement_submission_id, size_label)`.

The migration passed PHP syntax validation, its SQL was reviewed using `migrate --pretend`, and it was applied successfully. `migrate:status` and `db:table` confirmed the resulting development schema.

#### 2. Automated schema tests

Created:

`tests/Feature/MeasurementSubmissionSchemaTest.php`

Verified with:

`php artisan test tests/Feature/MeasurementSubmissionSchemaTest.php`

Result: **4 passed, 21 assertions, 0 failures**.

Coverage:
- Required measurement tables and columns exist.
- Required unique indexes exist.
- Required foreign keys exist.
- Review fields and optional individual-measurement details are nullable.

The test suite uses the project's SQLite in-memory configuration with `RefreshDatabase`, separately from the development database used for the migration inspection.

#### 3. Approved product direction

The intended workflow supports:
- Individual measurements per person/garment.
- Commercial-size quantity distributions, such as S, M, L, and XL.
- Excel uploads that are parsed into validated canonical records; the original workbook must be deleted after processing, including failure paths.
- Separate tracking of measurement method and input source.
- A dedicated, secure measurement access token, not the existing generic order-view token.
- Saved progress, quantity reconciliation, staff review, correction requests with reasons, revision preservation, and a production-readiness gate requiring accepted measurements.

These are approved design goals, **not implemented functionality**.

#### 4. Important constraints

- Product specifications are organization-specific; they are not a global product catalogue.
- Do not silently reclassify legacy specifications whose `product_type` is null.
- Candidate garment types include `shirt`, `trouser`, `shorts`, `pinafore`, `overall`, and `jumpsuit`; eligibility rules still need to account for product units.
- Do not assume that `pair`, `set`, or `pack` quantities equal the number of people being measured.
- Fabric sold by the yard must not be treated as a garment measurement requirement.
- No spreadsheet parsing library was found installed. Do not install one without explicit approval.
- The existing public order access token must not be reused for measurement write access.
- The database schema does not yet enforce allowed method/status values or create subsequent revisions through application logic.
- Preserve all existing working-tree changes. Do not reset, restore, or overwrite unrelated work.

#### 5. Resume point — next session

**Resume with review of `tests/Feature/MeasurementSubmissionSchemaTest.php` and its passing result; do not repeat completed migration work.**

Next controlled step:
1. Record this checkpoint.
2. Review the schema test and current working tree if needed.
3. Proceed to the next approved, narrowly scoped unit: measurement-domain models and relationships, after checking existing model conventions and confirming the domain rules.
4. Add focused tests before moving on to measurement entry, Excel parsing, review workflow, access control, or production-readiness enforcement.

Do not build the entire measurement workflow in one step. Continue the established UNDERSTAND → ANALYZE → SCOPE → DESIGN → APPROVE → BUILD → TEST → REVIEW → LOG → CONTINUE pipeline.

**Checkpoint boundary:** Database schema and schema tests are verified. No measurement UI, public submission endpoint, Excel parser, review workflow, dedicated measurement token, or production gate has been implemented or verified.

---

## Development Checkpoint — 2026-10-20
### Order Garment Measurements: Domain Models and Relationships

**Pipeline position:** BUILD → TEST → REVIEW → LOG
**Status:** IMPLEMENTED; FOCUSED TESTS VERIFIED

Implemented:
- MeasurementSubmission model with order-item and reviewer relationships.
- IndividualMeasurement model with JSON measurement casting.
- MeasurementSizeQuantity model with integer quantity casting.
- Ordered child relationships for individual measurements and size quantities.
- OrderItem relationship returning measurement submissions in descending revision order.
- Model tests using manually created fixture records; no unnecessary QuotationFactory was added.

Verification:
- MeasurementSubmissionModelTest: 3 passed, 11 assertions.
- MeasurementSubmissionSchemaTest: 4 passed, 21 assertions, previously verified.
- These results verify the current model and schema units only, not the complete measurement workflow.

Not implemented:
- Measurement entry and saving workflow.
- Secure, dedicated measurement access tokens.
- Spreadsheet parsing and temporary-upload cleanup.
- Submission validation, staff review, correction requests, and revision creation.
- Backend production blocking until the required measurement revision is accepted.

Next unit:
DESIGN the measurement submission lifecycle, allowed transitions, revision rules, validation requirements, and production-eligibility contract before implementing workflow logic.

Preserve all existing working-tree changes. No commit or unrelated cleanup performed.
### 2026-10-20 — Measurement Eligibility Decision: SCOPE CHANGE (design agreed, not implemented)
- Eligibility is now an explicit staff decision per order item (pending default, required, not_required) with reason and an append-only audit table; replaces garment-type-based eligibility. Never inferred from product_type.
- Rules: active actor + measurements.eligibility.manage; reason 10-1000 chars; no-op rejected; no return to pending; not_required blocked while a submitted/accepted revision exists (defaults, pending confirmation).
- Future production gate treats pending as unresolved (pending confirmation).
- Evidence requested: action/model conventions, User active flag, RbacTest count, git and migration state. No code changed.
### 2026-10-20 — Reconciliation: Unlogged Measurement Eligibility Work Found
- Present in repo (from user-run output; contents/tests not yet reviewed): migration 2026_10_19_193822 (product_type snapshots, batch 43) and 2026_10_20_100000 (measurement_eligibility columns on order_items, batch 45); OrderItemMeasurementEligibilityAudit model; OrderItem eligibility fields and audit relationship; permission measurements.eligibility.manage seeded; app/Actions/Measurements/ (contents unknown).
- Column names are measurement_eligibility*, not measurement_requirement; plan adjusted to existing names.
- Git: HEAD 4eb57d7 equals origin/wip/coordinator-check-offers (pushed). Measurement, snapshot and RBAC changes uncommitted.
- Unverified: eligibility action behaviour, its tests, RbacTest expectation. No code changed this session.

### 2026-10-20 — Measurement Eligibility Decision: VERIFIED (focused), gaps identified
- Existing action ResolveOrderItemMeasurementEligibility, audit model/table and permission measurements.eligibility.manage reviewed against the five rules; all met.
- `php artisan test` RbacTest + MeasurementSubmissionModelTest + MeasurementSubmissionSchemaTest: 26 passed / 188 assertions / 0 failed (user-run). Includes eligibility audit, history, denial and validation tests.
- Gaps: no-op decisions accepted; not_required not blocked while submitted/accepted revision exists (pending approval); audit rows not append-only.
- EnsureOrderMeasurementsReadyForProduction exists; call site and gate tests UNVERIFIED.
- Measurement, snapshot and RBAC changes remain uncommitted.

### 2026-10-20 — Measurement Production Gate: Wiring Found, Untested
- EnsureOrderMeasurementsReadyForProduction is called at OrderController lines 305, 380, 430, 513, 593, 665, 731, 827 (uncommitted; +36 lines). No test references it. Which transitions each site guards is UNVERIFIED.
- Risk: pending is the column default and blocks production, so all undecided in-flight orders would be blocked on release; grandfathering undecided. Gate uses abort(422).
- Full-suite result since the gate was wired: UNKNOWN.
- Next: classify call sites, gate tests, eligibility no-op/not_required guards (awaiting approval), grandfathering decision.
### 2026-10-20 — Measurement Gate: Full Suite 685 passed / 2 failed
- `php artisan test` (user-run): 685 passed / 2 failed / 2564 assertions. One failure: QualityControlTest "coordinator can resubmit corre…" returns 422 (gate abort) at line 523. Second failure not captured (tail cut).
- Gate is called at 8 OrderController sites (305, 380, 430, 513, 593, 665, 731, 827). Context shows it also guards coordinator assignment (305) and unmark (430), which are not production start (INFERRED). Scope narrowing proposed, not approved.
- No gate test exists. Grandfathering undecided. Nothing committed.
### 2026-10-20 — Measurement Gate: Production Entry Confirmed (proposal pending)
- Order enters in_production only in assignCoordinator when status is approved (OrderController ~334). Reassignment of in-production orders does not transition.
- Proposed: gate called there only when status is approved; remove the three later gates (grandfathers in-flight orders by status). Script prepared, not run. Expected fallout: OrderProductionPlanTest fixtures need eligibility decisions.
- Open: gate error UX (422 vs form error), eligibility guards, gate tests.

### 2026-10-20 — Measurement Gate: Moved to Production Entry — VERIFIED (existing tests only)
- Gate removed from start/complete activity and plan creation; now called once in assignCoordinator (line 306), only when order status is approved. Reassignment of in-production orders is not gated. Script scripts/move_measurement_gate.py; backups OrderController.php.pre-gate-narrowing.bak and .pre-gate-move.bak (delete before staging).
- `php artisan test` (user-run): 687 passed / 2587 assertions / 0 failed.
- Not verified: gate behaviour itself (no gate tests); existing fixtures did not trip the gate (reason unknown). Gate failure is a bare 422 (UX decision pending). Eligibility no-op and not_required guards pending approval. Release would block approved orders with undecided items until staff decide each item. Nothing committed.

### 2026-10-20 — Measurement Gate UX and Eligibility Hardening — IMPLEMENTED (not yet verified)
- Gate now throws ValidationException (key `measurements`) instead of abort(422), so assignCoordinator redirects back with a form error; transaction still rolls back.
- ResolveOrderItemMeasurementEligibility: rejects no-op decisions; blocks not_required while a submitted/accepted revision exists. OrderItemMeasurementEligibilityAudit made append-only (update/delete throw).
- Added tests/Feature/MeasurementGateTest.php (8 tests). Results pending.
- Pending: eligibility tests for the new rules; controller-level gate tests (blocked approved order, allowed reassignment); full suite; browser check of the error message; delete OrderController .bak files; grandfathering confirmed as by-status. Nothing committed.
### 2026-10-20 — Measurement Eligibility and Production Gate — VERIFIED (test level)
- `php artisan test tests/Feature/MeasurementEligibilityAndAssignmentTest.php` (user-run): 10 passed / 23 assertions. Full suite: 705 passed / 2622 assertions / 0 failed.
- Verified: no-op rejection, not_required guards (submitted/accepted blocked, draft allowed), unchanged state on rejection, append-only audit, assignCoordinator blocked/allowed/reassignment ungated.
- Not verified: browser display of the gate error; no eligibility decision UI; no lifecycle actions (draft/submit/accept/correct). Release blocked: all approved orders with items would be unable to enter production.
- Housekeeping: delete OrderController .bak files; decide on tracked .bak files; checkpoint commit recommended (exclude .bak and scripts/). Nothing committed.
- Next: eligibility decision UI, then lifecycle actions; garment-type snapshot tests unlogged.

### 2026-10-20 — Eligibility Decision UI: Include and Render Tests — IMPLEMENTED (not yet verified)
- @include('orders.partials.measurement-eligibility') added to orders/show between Order Items and the Payment grid (script include_eligibility_partial.py; backup in /tmp). Added MeasurementEligibilityRenderTest (4 tests: button + banner, no button without permission, hidden in production, history rendered). Results pending.
- Partial uses plain Tailwind rather than oy-* card classes; restyle after browser check.
- Pending: test output, npm run build, browser check. Lifecycle actions still missing, so not releasable. Nothing committed.

### 2026-10-20 — Measurement Collection: Defaults Approved; Unit 1 (gate move) starting
- Defaults accepted: gate moves from assignCoordinator to createProductionPlan/startProductionActivity, exempt when a production plan exists; eligibility decisions allowed while approved, or in_production with no plan; person count any >=1 for pair/set/pack, equal for piece; no drafts; 14-day expiry; one link per contact per order.
- Token design: store hash only, raw token in queued email with RateLimited('mail') middleware (QuotationInvitation is unqueued and stores the raw token; not copied).
- Pending: current code of the two methods; script, test updates. Nothing committed.

### 2026-10-20 — Measurement Gate: Moved to Plan Creation — IMPLEMENTED (not yet verified)
- Gate removed from assignCoordinator; now at start of createProductionPlan transaction (orders with a plan are grandfathered since a second plan is rejected earlier). Eligibility decisions allowed when approved, or in_production with no plan (controller and partial).
- Script scripts/move_gate_to_plan_creation.py; backups in /tmp. Expected test updates: assignment-block test, UI/render lock tests. Results pending. Nothing committed.
### 2026-10-20 — Measurement Gate at Plan Creation — APPLIED; 3 expected test failures
- Gate now only in createProductionPlan (OrderController line 847); eligibility decisions allowed when approved, or in_production with no plan. php -l and view:cache clean.
- `php artisan test` (user-run): 712 passed / 3 failed. Failing (old behaviour): MeasurementEligibilityAndAssignmentTest "undecided item blocks coordinator assignment", MeasurementEligibilityRenderTest "decide button is hidden once order is in production", MeasurementEligibilityUiTest "decision is locked once order is in production". Failure messages not seen.
- Pending: rewrite those tests; add plan-creation gate tests; then measurement_links unit. Nothing committed.
### 2026-10-20 — Gate Move: Tests Updated — IMPLEMENTED (not yet verified)
- Rewrote 3 tests to the new behaviour (assignment not gated; decide button/decisions allowed in production until a plan exists). Added MeasurementPlanGateTest (plan creation blocked with undecided item, allowed with not_required). scripts/update_gate_tests.py. Results pending.
- Next: measurement_links migration/model/token action, public page, coordinator accept screen, sending UI. Nothing committed.
### 2026-10-20 — Plan Gate Tests: Fixture Fix (pending run)
- `php artisan test` (user-run): 715 passed / 2 failed. Three rewritten gate tests pass. MeasurementPlanGateTest failed with "activity ids field is required": seeder returned no required activities (test fixture, not application).
- Fix: tests create their own required activity (scripts/fix_plan_gate_fixture.py). Result pending. Nothing committed.
### 2026-10-20 — Measurement Links Slice 1: Schema, Model, Relation — IMPLEMENTED (tests pending)
- Full suite before this slice: 717 passed / 2662 assertions / 0 failed (user-run). Git HEAD 4eb57d7; measurement work uncommitted.
- Added migration 2026_10_20_120000 (measurement_links: hashed token, expires_at, access/sent/revoke fields, is_active_slot, unique (order, contact, slot)), MeasurementLink model (token_hash hidden), Order::measurementLinks(), MeasurementLinkSchemaTest.
- Defaults assumed pending user confirmation: permission measurements.links.manage (admin; super-admin automatic), issuers = current coordinator + admin + super-admin, one link per contact per order, 14-day expiry.
- Next: IssueMeasurementLink / RevokeMeasurementLink / ResolveMeasurementLink actions with tests; permission + RbacTest expectation.

### 2026-10-20 — Measurement Links Slice 2: Actions — Focused Tests (fixture fix)
- `php artisan test tests/Feature/MeasurementLinkActionsTest.php tests/Feature/RbacTest.php` (user-run): 23 passed / 1 failed / 169 assertions. RbacTest 15 passed (permission count with measurements.links.manage accepted).
- Failure: test_actor_without_permission_or_inactive_is_denied. Cause: test helper reused one `admin` role, so the later call granted the permission to the earlier actor. Test defect, actions unchanged. Fixed with distinct role slugs; re-run result pending.
- Still open: grant measurements.links.manage to the admin role in RbacSeeder (block not yet inspected); HTTP/UI/email entry points; checkpoint commit unconfirmed (HEAD last seen 4eb57d7).
### 2026-10-20 — Measurement Links: Findings
- Git (user-run): HEAD 4eb57d7 = origin; checkpoint commit still not made. Measurement eligibility, gate and link work uncommitted.
- RbacSeeder: admin role at line 482, sales 561, finance 683; roles synced via sync() at line 751. Grant of measurements.links.manage to admin pending inspection of the admin block.
- Re-run of MeasurementLinkActionsTest after the fixture fix: result pending.
### 2026-10-20 — Measurement Links Slice 3a VERIFIED; 3b-1 (mail + HTTP) IMPLEMENTED
- `db:seed --class=RbacSeeder` ran; `MeasurementLinkActionsTest` + `RbacTest`: 24 passed / 170 assertions (user-run). Admin grant of measurements.links.manage confirmed.
- Added (tests pending): MeasurementLinkInvitation mailable (synchronous, NOT queued so the raw token never enters jobs/failed_jobs), emails.measurements.invitation view, MeasurementLinkController (store: issue + send, sent_at only on success; revoke), routes orders.measurement-links.store / .revoke, placeholder public route measurements.public.show (404), MeasurementLinkHttpTest (5).
- Decision (default, unconfirmed by user): sync mail; mail and controller before public page.
- UI on orders/show intentionally withheld until the public page exists.
- Git: checkpoint pushed by user earlier; this slice uncommitted.
- Next: public entry page (resolve token, rate limiting, show required items), then individual and size-quantity entry.

### 2026-10-20 — Measurement Links Slice 3b-1: VERIFIED (focused)
- `php artisan test tests/Feature/MeasurementLinkHttpTest.php` (user-run): 5 passed / 18 assertions.
- Routes registered: orders.measurement-links.store, orders.measurement-links.revoke, measurements.public.show (placeholder, 404).
- Verified: admin issue + synchronous mail with sent_at set; mail failure leaves sent_at null and shows an error; no permission -> 403, nothing sent; revoke needs a reason; link from another order -> 404; mail not queued.
- Not done: UI on orders/show (withheld until the public page exists); public entry page; full suite not rerun; slice uncommitted.
- Check: subject line of MeasurementLinkInvitation (terminal echo showed it truncated).

### 2026-10-20 — Measurement Links: Multi-Contact Send (coordinator request) — IMPLEMENTED (tests pending)
- Requested: the order coordinator can send the measurement link to selected contacts.
- MeasurementLinkController::store now takes contact_ids[] (1-10, distinct); one link and one synchronous email per contact; per-contact failures reported by name without blocking others. HTTP tests updated to contact_ids plus 2 new tests. Results pending.
- Finding: measurements.links.manage is held only by admin/super-admin; coordinator access needs a role grant (production role block not yet inspected).
- Public page still 404, so links are dead until the entry-page unit. Do not send real links before it ships.
- Next: grant permission to the coordinating role, order-show panel (contact picker, link list, revoke modal) after inspecting orders/show and quotation-send.js.

### 2026-10-20 — Measurement Links: Coordinator Grant VERIFIED; Order Panel — Render Tests Fixture Fix
- RbacSeeder re-run; measurements.links.manage granted to the production role. `MeasurementLinkHttpTest` (first 7) + `MeasurementEligibilityRenderTest` + `RbacTest`: 26 passed / 174 assertions (user-run). `view:cache` clean; partial included at orders/show line 2180.
- 2 new render tests failed with 403: test users lacked orders.view / order visibility (Gate view), so the page never rendered. Test defect; application unchanged. Fixture fixed; re-run pending.
- Public entry page still unbuilt: links are dead. Uncommitted.

### 2026-10-20 — Measurement Link Email Queue: VERIFIED (focused)
- `php artisan test tests/Feature/MeasurementLinkQueueTest.php tests/Feature/MeasurementLinkHttpTest.php` (user-run): 11 passed / 33 assertions. Old synchronous tests removed.
- Queue run: first attempt failed in Mail::send, retry succeeded (backoff 10s). Exception message not read (tail cut it off); likely transient SMTP/rate limit (unconfirmed).
- queue:failed contains only the older OrderCreated/OrderApproved*/WhatsApp rows from 2026-10-14..16 (visible portion); no measurement jobs seen.
- Full suite not rerun; measurement-link work uncommitted; public entry page still a 404 stub; links are dead.

### 2026-10-20 — Measurement Links: Coordinator Send, Queue, Order Panel — Full Suite VERIFIED
- `php artisan test` (user-run): 742 passed / 2754 assertions / 0 failed (47s). Measurement link email delivered via queue worker (user-reported).
- Included: MeasurementLinkController (multi-contact send), SendMeasurementLinkEmail (queued, encrypted, rate-limited, retries), MeasurementLinkInvitation, email view, orders/partials/measurement-links, routes, production role grant of measurements.links.manage.
- Fixed in browser: contacts use first_name/last_name (partial ordering and name display).
- Public entry page still a 404 stub; links are dead until it ships. Browser check of panel gating/revoke not reported.

### 2026-10-20 — Public Measurement Page (read-only) — IMPLEMENTED (tests pending)
- Prior state (user-run): full suite 742 passed / 2754 assertions; link work committed and pushed (user-reported).
- Added PublicMeasurementController, views measurements.public.show/invalid (self-contained, not layouts.public), route measurements.public.show now live (throttle 30/min). Headers: X-Robots-Tag noindex, Referrer-Policy no-referrer, Cache-Control no-store. Any invalid/expired/revoked token returns the same generic 404 page. Shows required items only; records access.
- Tests: PublicMeasurementPageTest (3). Results pending.
- Next: garment field profiles config; measurement entry (individual and size-quantity); submission lifecycle; staff accept/correct screen; Excel upload (library not approved).

### 2026-10-20 — Public Measurement Page: VERIFIED (focused)
- `php artisan test tests/Feature/PublicMeasurementPageTest.php` (user-run): 3 passed / 16 assertions.
- Schema read: measurement_submissions.status defaults to 'draft' (B2 must set 'submitted' explicitly); measurement_method and input_source are unconstrained strings (app-level constants needed); no measurement_link_id column yet.
- Measurement entry design (B1-B6) awaiting answers: garment field lists, measurement_link_id, review permission, items without a profile.

### 2026-10-20 — Measurement Entry B2: SubmitMeasurements — IMPLEMENTED (tests pending)
- Prior: ValidateMeasurementPayloadTest 11 passed / 33 assertions (user-run). Browser: public page renders org, contact, required items (unit casing inconsistent: "Piece"/"piece"; cosmetic).
- Discrepancy: page showed link expiry 20 Oct 2026 (today); code sets issue + 14 days. Unexplained; tinker/date output requested.
- Added migration 2026_10_20_140000 (measurement_submissions.measurement_link_id, nullable FK), SubmitMeasurements (re-resolves token, locks order and items, all-or-nothing, new revision per submission with status submitted, only pending/correction items, errors keyed items.{id}.*), SubmitMeasurementsTest (8). Results pending.
- Next: B3 public entry form, B4 accept/correct actions with measurements.review, B5 review screen, B6 Excel (library unapproved).

### 2026-10-20 — Measurement Entry B2: Migration Applied; 7/8 Tests Pass
- Migration 2026_10_20_140000 ran (user-run). `SubmitMeasurementsTest`: 7 passed / 1 failed / 24 assertions.
- Failure: "a production plan blocks submission". Fixture kept the order `approved`; an approved order with a plan is unreachable. Test fixed to set in_production first (re-run pending). Action unchanged.
- Open: link #2 expiry anomaly (~1h17m instead of 14 days), cause unknown.
- Uncommitted: SubmitMeasurements, migration, config/measurements.php, ValidateMeasurementPayload, public controller/views, tests.

### 2026-10-20 — Measurement Entry B2 VERIFIED; B3 Public Entry Form (manual + commercial sizes) — IMPLEMENTED (tests pending)
- B2: `SubmitMeasurementsTest` 8 passed / 24 assertions (user-run). User confirms link emails are being delivered.
- User requirement: contact provides measurements manually, by Excel upload, or by choosing commercial sizes.
- B3 adds PublicMeasurementController::store, POST measurements.public.store (throttle 10/min), per-item method choice, profile-based person rows (one per unit for piece), size grid, per-item errors, received/under-review/accepted states, correction reason display, plain-JS public/js/public-measurements.js (page does not load the Vite bundle), PublicMeasurementSubmitTest (4). Results pending.
- Excel (B6) awaits approval: A phpoffice/phpspreadsheet (recommended) or B dependency-free reader.
- Open: link expiry anomaly (dev links ~1-5h); B4/B5 staff accept/correct and review screen; measurements.review permission.

### 2026-10-20 — Drafts Approved; phpspreadsheet Installed
- User approved: reverse "no drafts"; per-item submit; staff progress on the order panel.
- composer require phpoffice/phpspreadsheet resolved ^5.10. Composer reported 2 security advisories affecting 1 package (not identified; `composer audit` requested). Excel parser held until reviewed.
- Pending: order 12 garment-type fix output.
- Build order: B3a SaveMeasurementDraft (+ draft flag in validator), B3b per-item submit, B3c form (add person, top bar, save), B3d staff progress, B6 Excel.

### 2026-10-20 — Measurement Entry B3: VERIFIED (focused); Audit Findings
- `php artisan test tests/Feature/PublicMeasurementSubmitTest.php` (user-run): 4 passed / 16 assertions.
- Git: HEAD 0687ffb = origin (B2 committed and pushed). B3 files, composer.json/lock uncommitted; RbacSeeder.php.bak tracked and modified; release.zip deleted; scripts/ untracked.
- composer audit: 2 advisories, both in league/commonmark <=2.10.1 (medium: DisallowedRawHtml bypass; high: GFM table DoS). Not phpspreadsheet. Exposure depends on rendering untrusted Markdown (unchecked). Does not block B6.
- Link expiry anomaly: still unexplained (output not supplied).
- Full suite not rerun since B3.
- Next: commonmark update check, full suite, B3 checkpoint commit, B3a draft design for approval.

### 2026-10-20 — Measurement Entry B3: Full Suite VERIFIED
- `php artisan test --compact` (user-run): 768 passed / 2843 assertions / 0 failed (45s).
- B3 public entry form verified at test level (PublicMeasurementSubmitTest 4 passed / 16 assertions). Browser verification not reported.
- Correction: public-measurements.js lives at resources/js/ (imported in app.js), not public/js/.
- composer audit: 2 league/commonmark advisories (<=2.10.1), not phpspreadsheet; update check pending.
- Link expiry anomaly still unexplained.
- Next: checkpoint commit, then B3a (SaveMeasurementDraft) design for approval.

### 2026-10-20 — Measurement Drafts (B3a): UX DESIGN REVISED (awaiting approval)
- Requested: public form shows entries one at a time; an add icon creates a person entry; saved entries appear as summary rows with an edit icon (and remove); repeat until the item is complete.
- Code read: SubmitMeasurements requires payloads for all pending items (blocks per-item submit); ValidateMeasurementPayload has no draft mode; strict unit 'piece' => entries must equal quantity.
- Design: draft = measurement_submissions row status 'draft' per item; entries upserted by position via SaveMeasurementDraftEntry (token re-resolved, eligibility/no-plan checks, cap, locking, updated_at conflict check); size grid saved as draft; per-item submit after full validation; staff panel shows per-item progress.
- Defaults pending approval: draft owned by item; survives revoked/expired link; same row cap; AJAX via $.ajax; correction cycle prefilled from previous revision (user to confirm).
- Git: B3 appears committed (not in status; hash unconfirmed); composer.lock (commonmark 2.10.4) uncommitted.
- Open: link-expiry anomaly (action code/timezone output still missing), full suite after commonmark update.
- No code changed.

### 2026-10-20 — Measurement Drafts (B3a) Unit 1: Backend — IMPLEMENTED (tests pending)
- Design approved ("continue"); correction-prefill default (yes) applied; updated_at conflict check deferred (second-precision timestamps cannot detect near-simultaneous saves; draft_version column proposed).
- Added: ValidateMeasurementPayload::person() and ::draftSizes() (single-person full validation; size grid without total reconciliation); SaveMeasurementDraft (saveEntry add/edit by position, removeEntry with renumbering and empty-draft deletion, saveSizes; token re-resolved; order open/no-plan; item must be required and in draft or correction_requested; method switch replaces other rows; cap and strict-quantity ceiling; correction drafts copy the previous revision).
- Tests: tests/Feature/SaveMeasurementDraftTest.php (15). Results pending.
- Known interim: SubmitMeasurements treats an item with a draft as not pending until Unit 2 (per-item submit). Possible issue: measurement_submissions.submitted_at nullability (drafts leave it null).
- Git (user-run): HEAD d7a6043 (B3 public entry form), 1 commit ahead of origin; composer.lock (commonmark 2.10.4) uncommitted; RbacSeeder.php.bak modified, release.zip deleted, scripts/ untracked.
- Open: link expiry anomaly (action code and timezone output still missing); full suite after commonmark update.

### 2026-10-20 — Measurement Drafts (B3a) Unit 1: Backend — IMPLEMENTED (tests pending)
- Design approved ("continue"); correction-prefill default (yes) applied; updated_at conflict check deferred (second-precision timestamps cannot detect near-simultaneous saves; draft_version column proposed).
- Added: ValidateMeasurementPayload::person() and ::draftSizes() (single-person full validation; size grid without total reconciliation); SaveMeasurementDraft (saveEntry add/edit by position, removeEntry with renumbering and empty-draft deletion, saveSizes; token re-resolved; order open/no-plan; item must be required and in draft or correction_requested; method switch replaces other rows; cap and strict-quantity ceiling; correction drafts copy the previous revision).
- Tests: tests/Feature/SaveMeasurementDraftTest.php (15). Results pending.
- Known interim: SubmitMeasurements treats an item with a draft as not pending until Unit 2 (per-item submit). Possible issue: measurement_submissions.submitted_at nullability (drafts leave it null).
- Git (user-run): HEAD d7a6043 (B3 public entry form), 1 commit ahead of origin; composer.lock (commonmark 2.10.4) uncommitted; RbacSeeder.php.bak modified, release.zip deleted, scripts/ untracked.
- Open: link expiry anomaly (action code and timezone output still missing); full suite after commonmark update.

### 2026-10-20 — Measurement Method Switch Override — VERIFIED (test level)
- SubmitMeasurements: posted method wins; on a switch the draft's old-method rows are deleted and the validated new-method rows are stored via storeRows(), all inside the submit transaction. Earlier partial application had omitted the store step (switched submit saved 0 rows); fixed.
- `php artisan test tests/Feature/SubmitMeasurementsTest.php` (user-run): 12 passed / 38 assertions (4 new switch tests).
- Pending: PublicMeasurementSubmitTest + full suite rerun, SaveMeasurementDraftTest (file missing), confirm-on-switch modal, browser verification, prior-revision test.

### 2026-10-20 — Measurement Link Expiry: anomaly resolved; 3-day minimum floor
- IssueMeasurementLink sets issue + 14 days; no other code writes expires_at. Dev links 2-6 have expiries exactly one hour after the next link's creation time, consistent with manual tinker edits (inferred). Not an application defect.
- Added MINIMUM_EXPIRY_DAYS = 3 floor in the issue action and a test assertion. Results pending.

### 2026-10-21 — Excel Upload B6 Slice 1: ParseMeasurementSpreadsheet — IMPLEMENTED (not yet verified)
- Decisions: upload replaces the item's draft entries after a confirm; contact-facing only; one template per garment profile (individual) plus a Size/Quantity template.
- Added ParseMeasurementSpreadsheet (xlsx/csv, 2 MB, read-only values-only, header match, row-numbered errors, all-or-nothing, formula-prefix stripped) and ParseMeasurementSpreadsheetTest (10). Saves nothing.
- Pending: test results; Slice 2 (replace-draft save, endpoint, throttle, temp-file cleanup, input_source = excel); Slice 3 (template download, UI confirm).
- Open from earlier: confirm modal on method switch, SaveMeasurementDraftTest (missing), full-suite rerun, browser checks.

### 2026-10-21 — Excel Upload B6 Slice 2: upload endpoint — IMPLEMENTED (not yet verified)
- SaveMeasurementDraft::replaceFromImport, PublicMeasurementController::uploadSpreadsheet, route measurements.public.upload (throttle 5/min); temp file deleted in finally; input_source = excel.
- Pending: lint/route output, tests, template download, UI with replace confirm, BOM handling.

### 2026-10-21 — Excel Upload B6 Slice 2: lint and route VERIFIED; tests written
- Lint clean on SaveMeasurementDraft, PublicMeasurementController, routes/web.php; route measurements.public.upload registered (POST, throttle 5/min).
- MeasurementUploadTest (6) written; results pending.

### 2026-10-21 — Excel Upload B6 Slice 2: VERIFIED (test level)
- `php artisan test tests/Feature/MeasurementUploadTest.php` (user-run): 6 passed / 14 assertions.
- Pending: Slice 3 (BOM strip, template download, upload UI with replace confirm), sizes-upload endpoint test, full suite, browser checks.
- Earlier open items: confirm modal on method switch, SaveMeasurementDraftTest (missing), prior-revision test.

### 2026-10-21 — Excel Upload B6 Slice 3: build, views, route OK; test append needs fix
- npm run build, view:cache, route measurements.public.template and controller lint passed (user-run).
- The BOM test append wrote a literal "\n" into ParseMeasurementSpreadsheetTest (script escaping error); correction supplied. Test results pending.

### 2026-10-21 — Excel upload: security scan and row cap — IMPLEMENTED (not yet verified)
- Added ScanSpreadsheetUpload (zip signature, entry count, 20 MB unpacked, ratio, macros/external links/embeddings, path traversal, DOCTYPE/ENTITY; CSV NUL/zip) run before the reader. Parser reads values only, first sheet, read-filtered to the needed rows/columns; individual() takes a limit (item quantity for piece items) and counts but never parses extra rows. Controller authorises link and item before touching the file; JS shows the "extra rows ignored" notice.
- Tests written: SpreadsheetSecurityTest (8), ParseLimitTest (5). Results pending. ParseMeasurementSpreadsheetTest literal "\n" repair included.
- Next: measurement review/approval, awaiting decisions above.
- Still open: queue mail fix (Mailtrap 535), item 13 product_type, three-option layout verification, coordinator eligibility button.

### 2026-10-21 — Measurement review action VERIFIED; measurements pagination — IMPLEMENTED (not yet verified)
- ReviewMeasurementSubmissionTest (user-run): 11 passed / 16 assertions.
- orders/partials/measurement-submissions paginates 5 per page (measurements_page); resources/js/measurement-pager.js swaps #measurement-submissions in place with pushState/popstate; shared ajax-list.js untouched (single-form module).
- Pending: build/test output, browser check; measurements.review seeding and review buttons.

### 2026-10-21 — Measurement Review Slice 1: permission measurements.review — VERIFIED
- Added measurements.review to RbacSeeder (definition, admin grant, production grant). RbacTest expected list updated.
- Access still limited by CanViewOrderMeasurements to active admin, super-admin and the current coordinator.
- `php artisan test tests/Feature/RbacTest.php tests/Feature/ReviewMeasurementSubmissionTest.php`: 26 passed / 150 assertions / 0 failed (user-run).
- Deployment note: run RbacSeeder on every other environment, or only super-admin can review.
- Next: Slice 2, MeasurementReviewController with accept and request-correction routes.



### 2026-10-21 — Measurement Correction Unit A: VERIFIED (test level)
- `php artisan test` MeasurementReviewHttpTest + SubmitMeasurementsTest + ReviewMeasurementSubmissionTest + MeasurementLinkActionsTest (user-run): 39 passed / 125 assertions / 0 failed.
- Verified: one fresh link and queued email per selected contact with the item reasons; refusal without contacts or with no-email, inactive or other-organization contacts (review not committed); new revision starts blank, rejected revision kept.
- Not done: Unit B (modal contact checkboxes). The current modal posts no contacts, so browser correction requests fail validation until Unit B ships. Full suite not rerun; work uncommitted.

### 2026-10-21 — Measurement Correction Unit B: Modal Contact Checkboxes — IMPLEMENTED (not yet verified)
- Correction modal lists active organization contacts (no-email contacts disabled), pre-ticks contacts holding an active link, keeps ticks and reopens on server error; Send stays disabled until a contact is ticked (resources/js/measurement-review.js).
- Modal wording now says previous entries are cleared; measurement-links panel expiry text now reads IssueMeasurementLink::EXPIRY_DAYS (was hardcoded 14).
- Added render test in MeasurementReviewHttpTest. Edited via scripts/correction_unit_b.py.
- Pending: test and build results; browser verification of the full correction cycle (reject, email, fresh link, blank form, three entry methods); full suite; commit.

### 2026-10-21 — Measurement Correction Cycle: Browser VERIFIED (user-reported)
- Request correction modal (contact checkboxes, Send enabled once a contact is ticked) works in the browser after scripts/correction_button_fix.py (document-level change handler, static disabled removed). Public quotation Confirm spinner fix: QuotationTest result not yet reported.
- Totals for the Unit B/button-fix test runs were not supplied. Work uncommitted; .bak cleanup pending.

### 2026-10-21 — Order Show Redesign Step 1: IMPLEMENTED (not yet verified)
- Added components/ui/{icon,stat,kv}.blade.php; orders/show header now uses orders.partials.status-badge instead of a hand-built @if chain, and header buttons have icons. Edited via scripts/ordershow_header.py (backup /tmp/ordershow_bak).
- Pending: OrderTest result, browser check, Step 2 (summary tiles, single paid/balance source).

### 2026-10-21 — UI Redesign Tracker: 98 Views Listed (from `find resources/views`)
HANDLED (this pass): layouts/app (shared sidebar include), layouts/partials/nav-links (collapsible groups, collapsed by default, active group opens, icon+label left), layouts/public (real active state, "Staff Login"), components/ui/{icon,kv,stat}, orders/show (Steps 1-2: header badge, icons, 4 summary tiles, paid/balance computed once), orders/partials/{status-badge,delivery-estimate,measurement-submissions (correction modal contacts, browser-verified),measurement-links (expiry text)}, public/quotations/show (confirm spinner; QuotationTest result unreported), emails/measurements/invitation (correction wording).
FUNCTIONAL, NOT RESTYLED: orders/{index,edit,partials/table,partials/measurement-eligibility}; measurements/public/*; quotations/*; deliveries/*, public/deliveries/activate; procurements/* and offers/*; earnings/*, wallet/*; quality-control/*; staff/*; leads/*.
NOT HANDLED: dashboard; organizations/*; contacts/*, contact-notes/*; assessments/*; follow-ups/*; product-specifications/*; auth/*; welcome, about, faq, how-it-works, contact, public/orders/show; layouts/public/app (unclear if used); 11 other email templates.
OPEN: orders/show Steps 3-5; Quotations/Deliveries sidebar links; OrderTest and browser results for sidebar/tiles unreported.
NEXT ORDER: orders/show -> orders/index + quotations -> deliveries + procurements -> dashboard + organizations -> rest.

### 2026-10-22 — Dashboard UI pass — IMPLEMENTED (not yet verified)
- Page: /dashboard (resources/views/dashboard.blade.php). Presentation only; routes, @can/permission gates, links and visible text unchanged.
- Cards: text badges (STF/ORG/LDS/QTN/ORD/PAY) replaced with x-ui.icon matching the sidebar (users, building, inbox, document, clipboard, wallet); arrow added to Manage/View labels; titles and descriptions moved from raw Tailwind utilities to oy-dashboard-card-title/-description; Payments placeholder now muted (no hover lift, neutral colour); footer card is a quiet note.
- CSS (resources/css/oneyard.css, dashboard block only): focus ring on card links, action hover state, "Coming soon" contrast raised, reduced-motion handling, new classes oy-dashboard-card-title/-description/-muted, oy-dashboard-icon-muted, oy-dashboard-note/-note-text. oy-dashboard-* is used by dashboard.blade.php only.
- Edited via scripts/dashboard_ui.py (backup /tmp/dashboard_ui_bak). Work uncommitted.
- Pending: npm run build, view compile, AuthenticationTest + ProcurementPolicyTest + EarningsPoolScreenTest + StaffWalletAdminTest, browser check (3 breakpoints, keyboard focus, Payments card).
- Needs approval, not done: dashboard cards for Procurement, Quality Control, Earnings and My Wallet; Quotations and Deliveries sidebar links.
- Next: orders/show Steps 3-5, then orders/index + quotations (per tracker).
- 2026-10-25: about.blade.php copy rewrite (accountability positioning, closing CTA "Request a Quote"). Copy only; markup, images, routes unchanged.
- 2026-10-25: faq.blade.php copy rewrite (objection-led questions, quotation step explained, CTA "Request a Quote"). Copy only; accordion hooks and markup unchanged.

### 2026-11-15 — Inventory, Consignment & Sales Module: DESIGN REVISED (awaiting approval)
- Scope change: multi-location (general warehouse + stores). Replaces earlier single-shop, per-catalogue-item design.
- Requirements recorded: intake types picking / thrift bale / lot (weight kg or lb, cost per lb); sales per yard; admin/super admin create stores and staff; one store coordinator per store (reassignable) plus assistants; warehouse consignments pushed to stores and acknowledged by the store coordinator; stores may add own inventory.
- Proposed: stores table (warehouse/store), store_staff with history and one active coordinator, intakes + stock_items (price and cost per item), stock_levels per location, append-only stock_movements, consignments with dispatch/receive/variance, store-scoped permissions, adjustment approval for reductions.
- Decisions pending: A cost allocation, B weighing, C pricing across stores, D price overrides, E staff in several stores, F warehouse permission, G customers, H adjustment approval, I part-payment.
- Inspection of existing conventions still requested. No code changed.
### 2026-11-15 — Inventory Module: Decisions Recorded; Design Revised (awaiting CONTINUE)
- Decisions: weight-based cost with manual cost entry allowed; per-store pricing, dynamic sale price, final price collected after sale is recorded, free negotiation; warehouse ops by super-admin + admin-permission staff; separate fabric-store customers; assistants add freely, reductions need coordinator approval; part-payment with balance.
- New requirement: sales by yard, kg or bale. Design: unit per stock item; raw bale (count) and lot (kg) items; processing records convert raw stock to yard items with manual cost and allocated-vs-consumed check; sale lifecycle recorded -> agreed amount -> payments; sale_amount_changes audit.
- Inspection: Laravel 13.32.0, PHP 8.4.1, UTC. No supplier/stock/fabric tables found (grep matched assessments only). is_active_slot pattern exists and will enforce one coordinator per store. route:list --columns invalid; re-run pending.
- Pending: staff-in-several-stores default, final-price granularity, guide-price authority, cost-mismatch policy. No code changed.
### 2026-11-15 — Stores & Staffing Slice 1a: VERIFIED
- Correction: tests/Feature/Stores = 16 passed / 48 assertions (not 15). Full suite (user-run): 848 passed / 3061 assertions / 0 failed.
- Migration 2026_11_15_100000 applied on MySQL as batch 48; db:table confirmed columns, unique slot indexes and foreign keys (restrict/set null) as designed.
- Residual: slot uniqueness proven on SQLite only; MySQL behaviour to be exercised in the 1d browser walkthrough. Nothing committed.

### 2026-11-15 — Stores & Staffing Slice 1b: Actions — IMPLEMENTED (not yet verified)
- Added app/Actions/Stores: StoreActionSupport (trait), CreateStore, UpdateStore, SetStoreActive, AssignStoreStaff, EndStoreStaffAssignment, ReassignStoreStaff; tests/Feature/Stores/StoreActionsTest.php (22).
- Rules: actor active + stores.manage; one warehouse; type fixed after creation; warehouse cannot be deactivated; staff only to active non-warehouse stores; one active store per user; new coordinator ends the previous one (reason recorded); reassignment also changes role in the same store; ending needs a reason (10-500 chars); lock order user -> store -> assignment rows; unique-violation races become validation errors.
- Defaults applied pending user change: code stays editable; coordinator replacement ends (not demotes) the old coordinator.
- Pending: test results; 1c (stores.manage permission definition + admin grant, StorePolicy, RbacTest list); 1d (controllers, routes, views, nav row, icon, JS). Nothing committed.

### 2026-11-15 — Stores & Staffing Slice 1b: VERIFIED
- `php artisan test tests/Feature/Stores` (user-run): 38 passed / 125 assertions (22 new StoreActionsTest). Full suite: 870 passed / 3138 assertions / 0 failed.
- Not covered: real concurrent requests (SQLite tests cannot race); locks and unique slots are the safeguard. Nothing committed.

### 2026-11-15 — Stores & Staffing Slice 1c: Permission and Policy — IMPLEMENTED (not yet verified)
- Added permission stores.manage (RbacSeeder definition; admin grant; super-admin automatic), RbacTest expected list updated (scripts/add_stores_manage_permission.py; backups /tmp/*.pre-stores.bak), StorePolicy (manage abilities need active user + stores.manage; view also allowed for the user's current store only), StorePolicyTest (4), StorePermissionSeedTest (2).
- Default applied: members cannot list stores; a "My Store" link is planned in 1d.
- Deployment: run RbacSeeder on every environment.
- Pending: test results, db:seed on dev. Then 1d (controllers, routes, views, nav row, icon, JS). Nothing committed.

### 2026-11-15 — Stores & Staffing Slice 1c: VERIFIED
- `php artisan test tests/Feature/Stores tests/Feature/RbacTest.php` (user-run): 59 passed / 298 assertions. Full suite: 876 passed / 3176 assertions / 0 failed. RbacSeeder run on dev (stores.manage present).
- Nothing committed.

### 2026-11-15 — Stores & Staffing Slice 1d-1: Store Screens — IMPLEMENTED (not yet verified)
- Added StoreController (index/create/store/show/edit/update/activate/deactivate; thin, calls the 1b Actions; validation lives in the Actions, so no Form Requests), routes stores.* (resource except destroy + activate/deactivate PATCH, in the auth+active group), views stores/{index,create,edit,show} + partials/form, Stores row in Administration nav, 'store' icon, StoreHttpTest (13). Edits via scripts/add_store_ui_hooks.py (backups /tmp/*.pre-stores-ui.bak).
- Behaviour: list for managers only; members open only their own store (no manage controls, no history); warehouse listed first; deactivate hidden for the warehouse; deactivating a store does not end staff assignments (to revisit when stock exists). Staff panel is read-only until 1d-2.
- Pending: test results, npm run build, browser walkthrough (incl. first warehouse creation on MySQL). Then 1d-2 (assign/replace/end/reassign modals + JS, My Store link). Nothing committed.

### 2026-11-15 — Stores & Staffing Slice 1d-1: VERIFIED (test level)
- `php artisan test tests/Feature/Stores` (user-run): 57 passed / 238 assertions. Full suite: 889 passed / 3251 assertions / 0 failed. view:cache and npm run build clean; route:list shows 8 stores.* rows (PUT|PATCH share one row; earlier count of 9 was wrong).
- Browser walkthrough (incl. first warehouse creation on MySQL) not yet reported. Nothing committed.

### 2026-11-15 — Stores & Staffing Slice 1d-2: Staff Assignment UI — IMPLEMENTED (not yet verified)
- Added StoreStaffController (assign / move / end, each delegating to the 1b Actions), routes stores.staff.assign|move|end and my-store, StoreController::mine() and show() staff data, views stores/partials/staff-panel + staff-modals (stores/show now includes the panel), resources/js/store-staff.js (registered in app.js), "My Store" sidebar row for users with an active assignment, StoreStaffHttpTest (15). Edits via scripts/add_store_staff_ui.py (backups /tmp/*.pre-stores-staff.bak).
- Behaviour: assign picker lists only active users with no store; "Make coordinator" and "Move" use the reassign Action; end needs a reason; a stale or foreign-store assignment in the URL is rejected (404 / validation error); a rejected submit reopens its modal; members see no staff controls. Default applied: assigning or moving into an inactive store is not offered.
- Pending: test results, npm run build, browser walkthrough (9 steps). After that Unit 1 is complete. Nothing committed.

### 2026-11-15 — Stores & Staffing Slice 1d-2: VERIFIED (test level); Unit 1 complete at test level
- `php artisan test tests/Feature/Stores` (user-run): 72 passed / 324 assertions. Full suite: 904 passed / 3337 assertions / 0 failed. view:cache, route:list (11 stores routes + my-store) and npm run build clean.
- Browser walkthrough (9 steps, incl. first warehouse on MySQL) not yet reported. Unit 1 uncommitted; checkpoint commit recommended.

### 2026-11-15 — Inventory Unit 2 (Stock Core): DESIGN PROPOSED (awaiting approval)
- Proposed: immutable intakes (picking / thrift bale / lot by weight), stock_items per unit (yard/kg/bale) with 6-dp unit cost, stock_levels per store with store guide price, append-only stock_movements via a single StockLedger service, stock_processings (raw bale/kg -> yard items, manual line cost, warn-and-allow cost difference), stock:reconcile command, block deactivating a store that holds stock.
- Permissions: warehouse.manage (admin+super-admin), inventory.view_all; store stock changed only by that store's active members; admins view-only on store stock; cost visible to coordinators and admins, not assistants.
- Defaults applied: free-text supplier name; no supplier payment tracking; intakes immutable (corrections via later adjustments unit).
- Slices: 2a schema/models, 2b ledger + intakes, 2c processing + reconcile, 2d permissions/policy, 2e UI. No code changed.

### 2026-11-15 — Stores & Staffing: Unit 1 appears committed (inferred); docs hygiene
- git status --short (user-run) lists only docs/PRODUCTION_LOG.md, docs/production_log.md and scripts/release-local.sh as modified; Unit 1 files are not listed, so Unit 1 appears committed (push state unknown).
- Issue: two log files differing only by case (PRODUCTION_LOG.md / production_log.md) exist and were both modified; choose one authoritative file. Browser walkthrough of Unit 1 still unreported.

### 2026-11-15 — Inventory Unit 2 Slice 2a: Stock Core Schema and Models — IMPLEMENTED (not yet verified)
- Evidence: bcmath installed (CLI); money is decimal(15,2) with decimal:2 casts; append-only convention = model hooks throwing LogicException (eligibility audit).
- Added migration 2026_11_15_120000 (intakes, stock_items, stock_levels, stock_movements [append-only, created_at only], stock_processings, stock_processing_outputs; all FKs restrict; unique (stock_item, store) on levels and unique stock_item on outputs; decimals: quantity 12,3, unit_cost 15,6, money 15,2, rate 15,4), models Intake, StockItem, StockLevel, StockMovement, StockProcessing, StockProcessingOutput, tests StockSchemaTest (9) and StockModelTest (7).
- Design adjustments: stock_processing_outputs table instead of a circular stock_items -> processings FK; INT-/PRC- numbers derived from ids (no stored number); every item keeps its origin intake; no edits to existing files (Store relations arrive in 2b).
- Deploy note: production PHP needs bcmath (2b onward).
- Defaults still open until 2d: cost visibility for assistants; admins view-only on store stock.
- Pending: test results, full suite, migration on dev (MySQL precision check via db:table). Then 2b (StockLedger, intake Actions, store-deactivation guard). Nothing committed.


### 2026-11-15 — Inventory Unit 2 Slice 2b: Supplier Intake Action — VERIFIED
- Implemented `app/Actions/Stock/RecordStockIntake.php` as a transactional supplier-intake action.
- Authorization: active Admin/Super Admin users or the active coordinator assigned to the receiving store. Assistants and coordinators assigned to other stores are denied.
- Picking intake supports multiple approved stock items. Repeated lines for the same item are consolidated before receipt posting.
- Bale intake requires a separately defined, approved raw stock item measured in kilograms. Supports kg and lb input, records the original weight and normalized kg weight, and links the raw item to its first bale intake.
- Lot intake is explicitly rejected until its workflow is implemented.
- Each receipt updates the store-specific stock level and moving weighted-average cost, creates an `IntakeItem`, and records an append-only `StockMovement` sourced to the intake. Global reference cost is not overwritten.
- Focused verification: `php artisan test tests/Feature/Stock` — **37 passed / 206 assertions** (user-run).
- `git diff --check` passed.
- Verification boundary: automated stock tests passed. Browser walkthrough, full application suite after this unit, and production deployment have not been reported. No commit or push recorded.


### 2026-11-16 — Inventory Unit 2 Slice 2c: Bale Processing Action — VERIFIED
- Implemented `app/Actions/Stock/RecordStockProcessing.php` as a transactional bale-processing action.
- Authorization: active Admin/Super Admin users or the active coordinator assigned to the processing store. Assistants and coordinators assigned to other stores are denied.
- Validates approved raw stock measured in kilograms, approved finished fabric measured in yards, and approved reusable-waste stock measured in kilograms with the `reusable-waste` category.
- Records consumed raw weight once, posts the processing-out movement, records finished and reusable-waste outputs, updates store-level weighted-average costs, and posts processing-in movements.
- Records recoverable and discarded waste separately; their combined weight cannot exceed the consumed weight. Discarded waste does not create stock.
- Combines duplicate finished-fabric output lines. Cost allocation differences are recorded as `consumed_cost - allocated_cost` and do not block processing.
- Starts the raw item's processing status on its first session. Completion and reopening remain separate audited operations.
- Verification: `php artisan test tests/Feature/Stock` passed (user-run). Test summary: [90mTests:[39m    [32;1m46 passed[39;22m[90m (244 assertions)[39m
- PHP syntax checks passed for the action and its feature test. `git diff --check` passed.
- Verification boundary: automated stock feature tests passed. Browser walkthrough, full application suite after this unit, and production deployment have not been reported. No commit or push recorded.

## Milestone: Integrated Store Management System Design — 2026-11-18

### Architectural direction

Oneyard Store Management is to operate as an integrated, store-centred
operational system. Each Store page is the entry point for that store's
operations. Stock, sales, inter-store movements, daily cash records,
reporting and future store features must work together within this structure.

### 1. Stock and inventory registration

- Stock and inventory records belong to an individual store.
- Registration captures item details, category, unit, initial quantity,
  initial unit cost, total initial cost, pictures, creator and recording date.
- New records begin in Pending status.
- The admin who created a stock record can edit that record and manage
  its status, including moving it from Pending through the approval process.
- Only approved stock is available for normal stock operations.

### 2. Store stock operations

The store's assigned coordinator or assistant handles permitted operations
from the relevant Store page.

- Sell approved stock and deduct the quantity sold.
- Dispatch available stock to another store as consignment.
- Record consignment receipts and discrepancies.
- Record returns and onward transfers to other stores.
- Enforce available-quantity limits on every operation.
- Maintain an auditable history of quantities, costs, values, locations,
  actors, dates and transaction references.

Stock ownership, physical location and movement must remain distinguishable.
Every store maintains its own stock records and operational boundaries.

### 3. Store sales and reporting

Sales are recorded against the store and stock item involved. Store reports
must derive their totals from recorded transactions and support daily, weekly,
monthly and yearly views, including quantities and sales values.

### 4. Daily opening and closing records

Each store can record daily opening balances for:
- Cash at hand.
- Cash in bank.

A day is an eligible market day when a valid opening record exists with both
opening balances recorded.

The store also records closing cash-at-hand and cash-in-bank balances.
The system should distinguish calendar days, eligible market days, days with
sales and days without sales. Sales and payment records should support
reconciliation against actual closing balances.

### 5. Store-centred access and navigation

- Store operations are initiated and managed from the relevant Store page.
- Only users actively assigned to that store as coordinator or assistant
  may perform the operations allowed by their role.
- Sensitive approvals and actions remain subject to their specific
  authorization rules.
- Administrators do not receive automatic store-operator privileges.
- The admin who created a stock record retains the specified ability to
  edit and manage its pending/approval status, subject to authorization.

### 6. Planned implementation sequence

1. Stock registration, pictures, initial quantity and cost, editing and approval.
2. Store sales and automatic stock deduction.
3. Consignment, receiving, returns and onward inter-store transfers.
4. Daily opening and closing cash records.
5. Daily, weekly, monthly and yearly store reporting.
6. Additional integrated Store features as business requirements develop.

### Delivery principles

This is the agreed architectural direction for the Store Management System.
Review and reuse existing working implementations where they fit. Do not
introduce disconnected modules or duplicate existing functionality.
Implement one production unit at a time, with authorization, validation,
audit history and automated tests. Record implementation and verification
separately; do not mark work verified without test evidence.

## 2026-11-18 — Store Stock Registration and Regression Verification

### Implemented
- Simplified stock registration by removing the separate supplier-intake and stock-review approval steps from the active workflow.
- Assigned store coordinators can register stock directly from their Store page.
- Registration captures stock details, category, grade, unit, initial quantity, unit cost, optional selling prices, and up to three product photos.
- Registration creates the store-owned stock item, its initial store inventory balance and valuation, and an auditable `opening_stock` movement.
- Stock visibility and operations remain restricted to users with active assignments to the relevant store.
- Assistants can view stock and perform permitted day-to-day stock operations but cannot create or edit stock-item master records.
- Legacy approval data and historical intake records remain preserved; legacy approval status does not block the active stock workflow.
- No separate global stock hub or general stock-item approval workflow is required.

### Verified
- Focused stock registration, HTTP, review-route, model, schema, processing, and consignment regression tests passed.
- **75 tests passed, 413 assertions, zero failures.**
- `git diff --check` was clean during the implementation review.

### Next
Proceed to the next production unit: coordinator-managed stock-item editing, preserving store ownership, inventory valuation, and the append-only movement ledger.

## 2026-11-18 — Store Stock Item Editing and Regression Verification

### Implemented
- Added coordinator-managed stock-item editing from the assigned Store's stock list.
- Coordinators can update item description, category, grade, suggested price, current market price, and add photos within the three-photo limit.
- Existing photos are retained during edits.
- Stock ownership, unit, classification, opening cost, inventory quantity, inventory valuation, and movement history are not directly editable through the item form.
- Inventory quantity and cost changes remain separate audited stock-movement operations.
- Assistants can view stock but cannot edit stock-item master records.
- Cross-store item editing is forbidden.

### Verified
- Focused stock edit tests: 14 passed, 61 assertions.
- Full stock regression suite: **79 passed, 432 assertions, zero failures.**
- Blade templates cached successfully and compiled views cleared.
- `git diff --check` reported no issues.

### Next
Review and implement the consignment return workflow, preserving stock ownership, store assignment boundaries, available-quantity checks, quarantine/reconciliation, and auditable movements.

## 2026-11-19 — Consignment Returns and Regression Verification

**Status: IMPLEMENTED AND VERIFIED**

Implemented a separate consignment return workflow. Returns do not modify the original dispatch or use the supplier-intake workflow.

- Destination-store coordinator or assistant can dispatch a return, limited to quantities previously acknowledged as good, less earlier returns, and the destination store's currently available stock.
- Return dispatch deducts destination available stock and records an append-only `consignment_return_out` movement.
- Source-store coordinator alone can confirm physical receipt.
- Receipt records the actual quantity received. Only that quantity is credited to the original source store at the original consignment line unit cost, with a `consignment_return_in` movement.
- Dispatched quantities not physically received remain uncredited and are visible as a return discrepancy.
- Multiple return events are supported for an original consignment.
- Added return models, relationships, controller, routes, views, actions, and migration.
- Applied migration `2026_11_19_120000_create_stock_consignment_returns_tables` successfully in batch 52.

**Verification**
- Consignment return and existing consignment regression suite: 35 tests passed, 209 assertions.
- Blade view cache build and clear: passed.
- `git diff --check`: clean.
- Return migration status: Ran.


## 2026-11-20 to 2026-11-21 — Store Operations and Dashboard

### 1. Store-specific customers and stock sales

**Implemented**
- Added Store-owned customer records. Store customers are distinct from CRM Contacts and Organizations; a customer belongs to a specific Store.
- Added Store customer registration and listing workflows.
- Added stock-sale workflows with sale records, sale lines, quantities, pricing and store-level transaction ownership.
- Added payment recording and payment history for stock sales.
- Added separate tip recording so tips are not treated as sale revenue or as payments reducing the sale balance.
- Added outstanding-balance handling based on recorded sale amounts and payments received.
- Added Store-scoped customer and sales routes, controllers, actions, models, views and feature tests.

**Verification boundary**
- Customer and sales feature-test files are present in the worktree.
- Exact final focused customer/sales test totals were not established by the evidence available for this log entry. Do not treat their presence as proof that the tests passed.
- Do not reuse CRM Contact or Organization records as Store customers.

### 2. Daily cash records

**Implemented**
- Added Store daily cash records with opening balances for cash at hand and cash in bank.
- Added closing balances and daily record history.
- Added Store-level relationships and routes for daily cash operations.
- Established the daily operating rule that sales and expenses require an eligible open daily cash record; operations must not continue against a closed day.
- Added schema support for Store ownership and the daily cash record structure.

**Migration evidence**
- The customer, stock sales, tip amount, generated stock-item identity and daily cash migrations were reported as run through batch 56.
- The daily cash Store ID composite-key migration is present in the worktree.
- No newer migration output is recorded here.

### 3. Store expenses

**Implemented**
- Added Store expense recording and listing, linked to the relevant daily cash record and business date.
- Added expense categories and payment-method recording.
- Restricted expense operations to appropriately assigned Store staff.
- Applied open-day validation and the agreed exclusions for goods purchases and debt repayments from ordinary expense recording.
- Added the expense action, controller, model, migration, routes, views and feature tests.

**Verified**
- Latest focused HTTP test result reported: **8 passed, 30 assertions**.
- Earlier complete `tests/Feature/Stores` result: **116 passed, 533 assertions**.
- `git diff --check` was reported clean at the expense implementation stage.
- Expense Blade view was implemented; mobile visual review was still outstanding.

**Migration status at last report**
- `2026_11_20_152000_create_store_expenses_table` was reported as **Pending**. Confirm its current status before deployment or claiming the expense schema is applied.

### 4. Store dashboard

**Implemented**
- Added the Store dashboard route and `StoreDashboardController`.
- Added a dedicated `StorePolicy::viewDashboard()` authorization rule:
  - Users with active `stores.manage` permission may view Store dashboards.
  - An active assigned Store coordinator may view their assigned Store dashboard.
  - Assistants and users without the required access are not automatically granted dashboard access.
- Added a dashboard entry point from the Store page, guarded by the dashboard policy.
- Added date-filtered Store reporting and operational summaries covering:
  - Sales revenue and transaction count.
  - Payments collected, grouped by payment date.
  - Units sold.
  - Outstanding receivables.
  - Current inventory value and inventory health.
  - Fast-moving stock.
  - Expenses and expense breakdowns.
  - Daily cash records.
  - Recent sales, payments, expenses and stock movements.
- Kept sales revenue distinct from collections. Tips are excluded from receivable reduction; current inventory is reported as current state, not as a historical inventory snapshot.
- Avoided unsupported profit, cash-flow or reconciliation claims and did not invent low-stock thresholds.

### 5. Chart.js integration

**Implemented**
- Added Chart.js as a project dependency.
- Added `resources/js/stores/dashboard.js` and registered it through `resources/js/app.js`.
- Replaced the dashboard's CSS-only revenue and collections bars with Chart.js canvas charts.
- Added responsive chart configuration, naira-formatted tooltips and compact value-axis labels.
- Added empty-data handling so a chart is not required when its corresponding trend dataset is empty.

**Build verification**
- `npm run build` completed successfully with Vite 8.3.0; 26 modules were transformed.
- `php artisan view:cache` completed successfully.
- The optional Fontaine font-fallback warning was non-blocking.
- Actual chart rendering and dashboard interactions in a browser have not yet been visually confirmed.

### 6. Current production state and outstanding verification

- Store creation, staffing, stock registration/editing, consignment workflows, customer/sales operations, daily cash, expenses and dashboard implementation are represented in the current worktree.
- The Git snapshot contains modified tracked files and substantial untracked Store, Stock, migration, view and test files. These changes remain uncommitted in the supplied snapshot.
- The Git snapshot also contains unexpected empty untracked files named `100,`, `200,`, `inactive` and `store`. They have not been deleted or modified.
- Both `docs/PRODUCTION_LOG.md` and `docs/production_log.md` are modified. This entry is being added only to the uppercase `docs/PRODUCTION_LOG.md`; the lowercase file is not being overwritten or reconciled as part of this update.
- The dashboard authorization patch using `Gate::authorize()` was previously identified as the correction for the controller's unavailable `$this->authorize()` method. Confirm the current controller and exercise the authorization paths before marking that behavior fully verified.
- Browser review remains outstanding for the Store operational screens and dashboard charts.
- Confirm the pending expense migration, run the appropriate focused and regression tests against the current worktree, and record their actual output before declaring the full Store system verified.

### Next production checkpoint

1. Inspect and verify dashboard authorization in the current controller and policy.
2. Confirm migration status, especially the Store expenses migration.
3. Run focused customer, sales, daily cash, expense, stock and dashboard tests, followed by the relevant Store regression suite.
4. Perform browser review of the Store workflows and confirm that Chart.js charts render with both populated and empty datasets.
5. Update this log with the exact test, migration and browser-verification results.

### 2026-11-21 — SCOPE CHANGE: Store Remittance to Finance — DESIGN PRESENTED
- Requested: each store remits its closing balance to finance; staff with admin, super admin or finance permission confirm or reject; used to show how much each store owes and its performance; a store with no remittance after 2 days is flagged. Opening and closing balances are already collected.
- Priority: before continuing the Store dashboard (paused).
- Proposed: store_remittances table (pending/confirmed/rejected), SubmitStoreRemittance and ReviewStoreRemittance actions, permission stores.remittances.review (admin, finance), no self-review, owing and flag computed in Africa/Lagos.
- Open: definition of expected remittance, 2-day rule, cut-over date, duplicates, resubmission after rejection.
- Status: DESIGN ONLY, awaiting CONTINUE/IMPROVE/REDO. No code changed.

### 2026-11-21 — Store Remittance Step 1: Schema, Model, Config — IMPLEMENTED (not yet verified)
- Added migration 2026_11_21_100000 (store_remittances: cash/bank amounts decimal(15,2), method, reference, note, status pending/confirmed/rejected, resubmits_id self-FK, submitted/reviewed audit fields; composite FK (store_daily_cash_record_id, store_id) -> store_daily_cash_records (id, store_id), copying the store_expenses pattern; indexes on store+status, daily record+status, store+date).
- Added StoreRemittance model (constants, casts, totalAmount via bcmath, relations; append-only guard: only review fields change, once, from pending; deletes blocked), config/stores.php (remittance_flag_days default 2, remittance_cutover_date from env, null = no filter), StoreDailyCashRecord::remittances().
- Tests: StoreRemittanceSchemaTest (9). Results pending.
- Deploy note: set STORE_REMITTANCE_CUTOVER_DATE to the deployment date; run migrate.
- Gaps: zero/negative amount rules arrive in SubmitStoreRemittance (Step 2); Store::remittances() deferred to Step 6.

### 2026-11-21 — Store Remittance Step 2: Tests Written (results pending)
- Added tests/Feature/Stores/StoreRemittanceSubmitTest.php (20 tests) using the StoreExpenseTest fixture style: coordinator and assistant submit; refusals for unassigned, other-store, inactive user, inactive store, ended assignment; open day and other store's day refused; zero, negative, 3-decimal and unknown-method input refused; closing-balance cap exact/over; partial remissions; rejected frees amount, confirmed still counts; resubmission once, only from a rejected row of the same day.
- Results pending.

### 2026-11-21 — Store Remittance Step 2: VERIFIED (folder level)
- `php artisan test tests/Feature/Stores` (user-run): 148 passed / 589 assertions. Previous 126 + StoreRemittanceSubmitTest (22 tests, earlier logged as 20 in error) = 148. Single-file result not separately captured.
- SubmitStoreRemittance verified: coordinator and assistant submit; refusals for unassigned, other-store, inactive user, inactive store, ended assignment, open day, other store's day, zero/negative/3-decimal amounts and unknown method; closing-balance cap; partial remissions; resubmission once from a rejected row of the same day.
- Not yet covered: no HTTP entry point, permission or UI; review action (Step 3).
- Stray-file check after pasting terminal output into the shell: pending.
- Uncommitted: Step 1 and Step 2 files. Commit recommended after Step 3.
### 2026-11-21 — Store Remittance Steps 1-2: COMMITTED
- Commit aa4bc4c on wip/coordinator-check-offers (user-run): 7 files, 877 insertions — SubmitStoreRemittance, StoreRemittance model, StoreDailyCashRecord::remittances(), config/stores.php, store_remittances migration, StoreRemittanceSchemaTest, StoreRemittanceSubmitTest.
- Not pushed as of this entry (push state unconfirmed; git credential issue open).
- docs/PRODUCTION_LOG.md remains uncommitted; lowercase duplicate production_log.md unresolved.
- Next: Step 3 ReviewStoreRemittance.

### 2026-11-21 — Store Remittance Step 3: ReviewStoreRemittance — IMPLEMENTED (not yet verified)
- Added app/Actions/Stores/ReviewStoreRemittance.php (permission stores.remittances.review; decisions confirm/reject). Rules: reviewer active and holds the permission; submitter cannot review their own remission; only pending remissions; reject needs a 10-1000 character reason, confirm takes an optional note; amount cannot be changed; locks daily record then remission (same order as submit); confirmation re-checks the day's closing-balance cap.
- php -l and git diff --check results pending. Tests pending: need the permission-granting helper from the Earnings tests.
- Step 4 will add the permission to RbacSeeder (admin, finance) and update RbacTest.
- Commit aa4bc4c (Steps 1-2) not pushed.

### 2026-11-21 — Store Remittance Step 4: Permission and Policy — IMPLEMENTED (not yet verified)
- Added permission stores.remittances.review to RbacSeeder (definition after stores.manage; granted to admin and finance; super-admin automatic) and to the RbacTest expected list, via an anchor-checked patch script.
- Added app/Policies/StoreRemittancePolicy.php: viewAny and view (reviewers; store staff for their own store), submit (active coordinator or assistant of an active store), review (permission, never on one's own submission).
- Added tests/Feature/Stores/StoreRemittancePolicyTest.php (7 tests). Results pending.
- Deploy note: run `php artisan db:seed --class=RbacSeeder` on every environment, or only super-admin can review.
- Uncommitted: Step 3 files (ReviewStoreRemittance, StoreRemittanceReviewTest) and Step 4 files. Commit aa4bc4c (Steps 1-2) not pushed.

### 2026-11-21 — Store Remittance Step 5: HTTP Endpoints — VERIFIED
- Added `StoreRemittanceController` and five authenticated, active-user routes: store history, store submission, reviewer queue, confirmation and rejection.
- Added `StoreRemittancePolicy::viewStore()` for store-level history authorization. Store history is scoped to the requested store; reviewer queue returns pending records only; reviewer decisions derive the store and submitter from the remittance record.
- HTTP tests: `StoreRemittanceHttpTest` — 7 passed / 18 assertions. Coverage includes store isolation, submission, outsider denial, pending-only queue, confirmation, rejection and self-review prevention.
- Action, policy and RBAC tests: 58 passed / 225 assertions.
- Store and RBAC regression command `php artisan test tests/Feature/Stores tests/Feature/RbacTest.php` completed with exit code 0.
- PHP syntax checks passed for the controller, policy and routes. `git diff --check` clean.
- Status: HTTP layer implemented and verified. Blade interface and browser review remain outstanding.
- No staging or commit performed.


### 2026-11-22 — Store Assigned Funds: DESIGN APPROVED

**Status: DESIGN APPROVED — IMPLEMENTATION NOT STARTED**

The Store Assigned Funds production unit has completed its design phase.
The design is approved and frozen for implementation. No assigned-funds
migration, model, action, controller, policy, route, view, permission,
or test has been implemented as part of this milestone.

#### 1. Funding purposes and amounts

- Supported purposes:
  - Daily transactions.
  - Physical purchases.
  - Utilities.
- Cash and bank amounts are separate values, each recorded to two decimal
  places and never treated as interchangeable.
- Both amounts must be non-negative.
- At least one amount must be greater than zero; both cannot be zero.
- Multiple funding assignments for the same store and business date are
  allowed.

#### 2. Funding request workflow

- An active Store coordinator or assistant may request funds for their
  assigned Store.
- Every request belongs to the current business date. Future-dated and
  backdated requests are not allowed.
- Any admin or super admin may approve and handle a Store-initiated request.
- A rejected request requires a mandatory rejection reason of at least
  10 characters.
- A rejected request cannot be edited or resubmitted; a new request must
  be created.

#### 3. Direct administrator assignments

- Admins and super admins may create direct funding assignments without
  a preceding Store request.
- An admin-created direct assignment may be approved and sent by its
  creating admin or a super admin.
- Another ordinary admin cannot approve or send an assignment created
  by a different admin.
- A super admin may handle an assignment created by any admin.
- An admin cannot create a direct assignment for a Store where that admin
  is currently an active coordinator or assistant.

#### 4. Dispatch and discrepancy correction

- Approval alone does not make funds available to a Store.
- Exact cash and bank amounts sent must be recorded at dispatch.
- Only the admin handling the assignment or a super admin may correct
  dispatch details.
- Dispatch corrections must preserve an audit trail, including the
  correction actor and timestamp.
- The Store must not receive a partial confirmation.

#### 5. Receipt confirmation

- Only the active Store coordinator may confirm receipt.
- The coordinator must confirm the exact cash and bank amounts recorded
  as sent.
- If either amount differs, confirmation is refused.
- The assignment remains awaiting receipt confirmation until the
  discrepancy is resolved by the handling admin or a super admin.
- Corrected dispatch details must be auditable before the coordinator
  can confirm the exact corrected pair.
- Duplicate and concurrent receipt confirmations must be prevented.

#### 6. Balance integration

- Pending, rejected, approved-but-unsent and sent-but-unconfirmed
  assignments do not affect Store balances.
- Only confirmed assignments affect balances.
- Confirmed assignments received before daily opening are added to the
  coordinator-entered opening cash and bank balances.
- The coordinator-entered opening values represent existing balances
  excluding those confirmed pre-opening assignments.
- Confirmed assignments received after opening are recorded as additional
  funds received during that business day. They must not be added
  retrospectively to opening balances.
- The daily closing form continues to record the actual cash and bank
  balances counted by the coordinator, including confirmed assigned
  funds received during the day and the effect of expenditure.
- Assignment amounts must never be counted twice.
- Each assignment must remain independently traceable.

#### 7. Daily closing restriction — DEFERRED IMPLEMENTATION

The agreed rule is to block new Store funding requests and new direct
funding assignments after the Store's daily cash record has been closed.

**Implementation timing:** This restriction must be implemented only
after the other assigned-funds components have been built, tested and
confirmed working. It is an approved requirement, but is deliberately
deferred from the initial implementation sequence.

All funding requests and assignments remain restricted to the current
business date.

#### 8. Approved implementation sequence

Implement one production step at a time:

1. Database schema, models and relationships.
2. Permissions, policies and authorization.
3. Store funding requests and direct administrator assignments.
4. Approval, rejection and dispatch.
5. Receipt confirmation and discrepancy correction.
6. Opening-balance integration.
7. Intraday assigned-funds and closing-balance integration.
8. User interfaces and validation.
9. Focused automated tests, security checks and regression tests.
10. Implement the deferred after-closing restriction and verify it.

Do not skip verification between production steps. Do not mark a feature
verified without actual test or command output.

#### 9. Existing architecture inspected

The design was based on inspection of the existing Store operations,
including:

- Store and StoreStaff models.
- StoreDailyCashRecord and StoreRemittance models.
- StorePolicy and StoreRemittancePolicy.
- StoreDailyCashController.
- StoreRemittanceController and StoreRemittancePageController.
- SubmitStoreRemittance and ReviewStoreRemittance actions.
- Daily cash and remittance migrations.
- Store routes.

Existing daily cash opening and closing currently record manually entered
cash and bank values. The assigned-funds implementation must integrate
with these records without weakening existing Store access controls or
remittance accounting.

No assigned-funds files or schema were created during the design phase.

#### 10. Restart point

**Next action: begin implementation Step 1 — schema, models and
relationships.**

Before editing:

- Inspect the current complete Store model, StoreDailyCashRecord model,
  relevant migrations, StoreStaff model and current migration conventions.
- Confirm the current worktree and migration state.
- Design the assigned-funds schema against the approved workflow.
- Present the Step 1 scope and design for approval before changing files.

Do not modify the existing remittance workflow or unrelated Store
operations unless a specific integration change is approved.

**Current milestone boundary:**
- Design: APPROVED AND FROZEN.
- Implementation: NOT STARTED.
- Automated verification of assigned funds: NOT STARTED.
- After-closing restriction: APPROVED, DEFERRED.
- No staging, commit or push performed for this milestone.


### 2026-11-23 — Store Assigned Funds and Store Sales: Progress Update

#### Store Assigned Funds
- Repaired the assigned-funds permission configuration.
- Verified with `php artisan test --filter=StoreFundAssignment`:
  57 passed / 200 assertions.
- Cleared compiled Blade views with `php artisan view:clear`.
- Added the central Store Funds workspace navigation link for an
  authenticated Store coordinator. The link targets only the Store
  associated with that user's active coordinator assignment.
- The coordinator navigation change is implemented; separate test
  verification for that specific link is not recorded here.

#### Store Sales
- `php artisan test --filter=StoreSalesCreateHttpTest`:
  5 passed / 21 assertions.
- `php artisan test --filter=StoreSales`:
  15 passed / 49 assertions.
- These results cover the Store Sales create workflow and its
  associated filtered tests.

#### Current milestone boundary
- Assigned Funds permission repair: VERIFIED.
- Assigned Funds focused test suite: VERIFIED — 57 passed / 200 assertions.
- Coordinator's own-store navigation link: IMPLEMENTED; separate
  verification not recorded.
- Store Sales focused tests: VERIFIED — 20 tests / 70 assertions
  across the two reported commands.
- No commit or push status recorded in this update.


### 2026-11-23 — Store-Owned Stock Management: APPROVED DESIGN CHECKPOINT (implementation pending)

- Purpose: allow a store's coordinator or assistant to correct the physical quantity and store-specific selling price of stock originally registered and owned by that store.
- Scope is limited to stock originally registered by the assigned store. Consignment-received stock is explicitly excluded from this first unit. Consignment reversal/correction remains a separate later unit.
- Existing stock registration and descriptive/master-data editing must remain unchanged.
- Approved interface direction: a separate "Manage Store Stock" operation on the stock detail page.
- Quantity input represents the total physical count, including quarantined stock. The system derives available quantity by subtracting quarantined quantity. A physical count below the quarantined quantity must be rejected.
- Only the difference in available quantity is recorded as an append-only stock movement. The adjustment records the actor, timestamp, reason, unit cost and movement value.
- Existing average unit cost is used to value the quantity adjustment and must remain unchanged.
- Quantity and price changes may be made independently. A request that changes neither value must be rejected.
- Store-specific price is held in `stock_levels.store_price`. A blank price input retains the existing store price. Changes require a dedicated append-only store-price history containing the old price, new price, actor, timestamp and reason.
- Global `stock_items.suggested_price` and `stock_items.current_market_price` must not be changed. Existing `stock_item_price_history` remains reserved for market-price history.
- Ownership qualification must require all three conditions: `stock_items.store_id` matches the user's active assigned store; a matching opening-stock movement exists for that item and store with `source_type = StockItem::class` and `source_id = stock_items.id`; and a matching `stock_levels` record exists for that store.
- Authorization must be enforced server-side for active store coordinators and assistants. Consignment-received stock must not become manageable merely because a destination `stock_levels` record exists.
- Implementation plan: add the transactional `ManageStoreStock` action; add the dedicated store-price history model and migration; add stock-adjustment movement types; expose a controller endpoint and PATCH route; add the stock-detail partial; then write focused action and HTTP tests.
- Implementation status: NOT IMPLEMENTED. No feature files were changed by the failed implementation-script preflight attempts.
- Last stopping point: the implementation script stopped because `resources/views/stock/partials` did not yet exist. The script incorrectly treated the missing destination directory as a preflight failure. The run reported that no files were changed and no backups were created.
- Script correction required before resuming: allow a not-yet-existing destination directory during preflight, then create parent directories during the write stage after all preflight checks pass and backups are made. Preserve the corrected method-scoped `show()` preflight; do not reintroduce a global occurrence check for `canManageItems`, which appears more than once in the controller.
- Verification status: NOT TESTED. No migrations, feature tests, full test suite, browser walkthrough, commit, or push have been reported for this unit.
- Resume instruction: continue with the corrected complete implementation script, inspect its resulting diff, add and run the focused tests, review the implementation, and update this log with actual test output before proceeding to the separate consignment-reversal unit.

### 2026-11-26 — Store Dashboard Audit and Metrics Rebuild — IN PROGRESS
- Audit of store 1 (user-run tinker output): sales 10 / 220,400.00; payments 13 / 210,400.00, tips 0; receivables 10,000.00; inventory value matches quantity x cost. Daily reconciliation ties on the total for 22 and 23 Nov (variance 0).
- Defects confirmed in StoreDashboardController: (1) throughput drops consigned stock (owner-store filter); (2) throughput ignores manual additions and consignment_out; (3) expected remittance mixes dispatch value, funds and expenses and depends on the date filter; (4) goods_purchase is 95% of expenses; (5) mixed-unit "units sold" and throughput chart; (6) period boundaries use UTC, not Africa/Lagos; (7) GREATEST() is MySQL-only.
- Approved definitions: owed = latest closed day counted balance minus confirmed remittances; overdue after config('stores.remittance_flag_days'); reconciliation on totals with cash/bank movement shown separately; stock accountability from the movement ledger; performance block with gross margin from cost snapshots; metrics in a tested class, Lagos days.
- Unit A: app/Support/Stores/StoreDashboardMetrics.php created (performance, receivables ageing, expenses, top items). Not yet wired to the controller. Verification against audited figures: pending.
- Data observation: 20 Nov never closed, 21 Nov has no record, 22 Nov opened 45,600 below the expected carry-forward. Cause unknown.
- Side findings (separate unit E): RecordStockSale uses today() in UTC for the business day; sales check quantity, not quantity minus quarantined; RecordStockSalePayment has no open-day check.
- Next: Units B and C.

### 2026-11-26 — Store Dashboard Metrics: Units A, B, C — IMPLEMENTED (verification noted below)
- Unit A (StoreDashboardMetrics) VERIFIED against store 1 tinker output: revenue 220,400.00; collections 210,400.00; receivables 10,000.00; COGS 154,820.00; margin 65,580.00 (29.8%); expenses 79,600.00 (operating 4,000.00, goods purchase 75,600.00). Lagos-day grouping confirmed.
- Defect found and fixed in Unit A: stock_levels.quantity is AVAILABLE stock (quarantine held separately), so available = quantity, not quantity minus quarantined. The old dashboard formula is also wrong.
- Unit B (StoreCashMetrics): daily reconciliation on totals (opening + collections + funds confirmed after opening - expenses vs counted close); remittances tracked against closing balance, not inside the day; owed = latest closed day counted balance minus confirmed remittances; overdue after config('stores.remittance_flag_days'); unclosed past days listed.
- Unit C (StoreStockAccountability): per item from the signed movement ledger (direction derived from type); compared with stock_levels; differences shown, never netted.
- Verification of B and C: pending tinker output (stores 1 and 2).
- Not yet done: Unit D (controller, view, charts, tests), Unit E (RecordStockSale/RecordStockSalePayment day handling).

### 2026-11-26 — Store Dashboard Rebuild: Unit D (controller, view, tests) — IMPLEMENTED
- Units B and C VERIFIED against store 1 and store 2 tinker output: reconciliation ties (variance 0.00 on 22 and 23 Nov), amount still to submit 75,800.00 (overdue, 3 days), unclosed day 20 Nov listed, stock balanced for all items in both stores. Earlier "doubled" movement sums confirmed as unsigned quantities (direction comes from type).
- StoreDashboardMetrics gained inventory() and recent(); StoreDashboardController replaced by a thin controller (old copy /tmp/StoreDashboardController.php.old); stores/dashboard.blade.php replaced (old copy /tmp/dashboard.blade.php.old). Mixed-unit throughput chart removed. dashboard.js unchanged (revenue and collections charts).
- Added tests/Feature/Stores/StoreDashboardTest.php (12 tests: Lagos day boundary, tips vs receivables, per-unit quantities and uncosted lines, expenses split, funds after opening, remittance overdue/confirmed, ledger direction, page access).
- Test results and browser verification: record from the next run.
- Open: Unit E (RecordStockSale and RecordStockSalePayment use UTC today()/no open-day check); 20 Nov never closed and 22 Nov opened 45,600 below the carry-forward, cause unknown; config('stores.timezone') defaults to Africa/Lagos in code (not in config/stores.php).

### 2026-11-26 — Unit E: Sale and Payment Business-Day Handling — SCRIPT PREPARED (not yet run or verified)
- Code read: RecordStockSale used today() (UTC) to find the open day; RecordStockSalePayment had no open-day check and accepted a client paid_at. No view posts paid_at for stock-sale payments (grep).
- Script scripts/unit_e_business_day.py: adds App\Support\Stores\StoreBusinessDay (Lagos today(), locked open-record check) and config('stores.timezone'); RecordStockSale uses it (message unchanged); RecordStockSalePayment requires today's open record, drops paid_at and stamps now(); existing *Sale* tests switched from today() to the resolver. Backups in /tmp/*.unitE.bak (delete before staging).
- New tests/Feature/Stock/SaleBusinessDayTest.php (7): no record, closed day, Lagos vs UTC boundary, payment refused when closed or unopened, payment on older sale allowed, paid_at ignored.
- Decision: payments on older sales are blocked when today is not open.
- Pending: run results, StoreSalesController::businessDayIsOpen and date-range inspection, remaining today() in tests.
- Follow-ups outside this unit: RecordStoreExpense:49 uses today(); RequestStoreFunds, CreateDirectStoreFundAssignment, ConfirmStoreFundAssignmentReceipt day derivation not inspected.
- Store Finance Pool design still awaiting CONTINUE / IMPROVE / REDO.

### 2026-11-26 — Unit E: Fix Script Halted; Controller Findings
- User-run: scripts/unit_e_fixes.py exited with no changes (StoreSalesHttpTest has no Store::query()->create anchor). Three failures from the previous run remain: paid_at test (microsecond precision), two StoreSalesHttpTest payment tests (no open day in fixture; foreign-sale payment returns redirect instead of 403 because the open-day check precedes the ownership check).
- Finding (grep): StoreSalesController::businessDayIsOpen (line 540) uses UTC today(); line 273 `$today = today()` drives dashboard ranges (lines ~300, 353, 364 whereBetween paid_at). Not yet inspected.
- Pending: files requested above; Finance Pool design awaiting CONTINUE/IMPROVE/REDO.

### 2026-11-26 — Unit E: Fix Script Reported Applied
- User-run: scripts/unit_e_fixes.py printed "Applied. Backups in /tmp/*.unitE2.bak" (terminal echo of the heredoc was garbled; application inferred from the success message, to be confirmed by git diff --stat).
- Pending: Stock and Stores folder run, diff stat, salesDashboard() Lagos-boundary change (method output requested), Finance Pool design decision.

### 2026-11-26 — Unit E: Sale and Payment Business-Day Handling — VERIFIED (test level)
- `php artisan test tests/Feature/Stock tests/Feature/Stores` (user-run): 383 passed / 1610 assertions / 0 failed. git diff --check clean.
- Applied: StoreBusinessDay resolver, config('stores.timezone'), RecordStockSale and RecordStockSalePayment on the Lagos day, payment open-day check after the ownership check (foreign sale returns 403), client paid_at dropped, StoreSalesController::businessDayIsOpen on the Lagos day, fixtures updated, SaleBusinessDayTest (7).
- Open: salesDashboard() still uses UTC today() and unconverted Carbon ranges (method read; patch pending lines 440-540); RecordStoreExpense:49 and fund-assignment day logic; Finance Pool design awaiting CONTINUE/IMPROVE/REDO.
- Uncommitted: Unit E plus the dashboard rebuild and remittance views; commit separately.

### 2026-11-26 — Unit E: salesDashboard Lagos Boundaries — VERIFIED (test level)
- `php artisan test tests/Feature/Stock tests/Feature/Stores` (user-run): 384 passed / 1612 assertions / 0 failed. SalesDashboardLagosDayTest (1) passed.
- StoreSalesController::salesDashboard now uses the Lagos day with paid_at ranges converted to UTC. Unit E complete for sale, payment and sales-dashboard day handling.
- Open: RecordStoreExpense:49 (UTC today()); sales filter ranges (lines ~262/265); fund-assignment day logic; 20 Nov unclosed / 22 Nov opening shortfall of 45,600; commit Unit E separately from the dashboard rebuild.
- Next: Store Finance Pool design decision.

### 2026-11-26 — Store Finance Pool: DESIGN APPROVED
- User: CONTINUE with coordinator weight 1.5.
- Frozen: 6 closed Lagos days per cycle from a cut-over date; net profit = collected-share gross margin minus operating expenses (goods purchases and reserve spend excluded); pool = min(15,000, 5% x net) x performance factor (40% sales days, 30% collection, 20% remittances on time, 10% stock balanced); 30% to a per-store reserve ledger (finance/admin spend with reason); 70% staff portion by points (coordinator 1.5, assistant 1.0, activity weight 30%), coordinator above any assistant and capped at 40% of the whole pool; finance finalizes, then store_bonus wallet entries; held for stock variance or overdue remittance.
- Build order: expense day fix, schema, calculator, allocation, finalization, reserve spend, UI.
- Pending: RecordStoreExpense.php (requested). No code changed.

### 2026-11-26 — Store Expense Business Day — SCRIPT PREPARED (not yet run or verified)
- RecordStoreExpense used UTC today() for the open-day lookup. scripts/unit_e_expense.py switches it to StoreBusinessDay::openRecordOrFail (same message and check order). New ExpenseBusinessDayTest (1). Backup in /tmp (delete before staging). Results pending.
- Next: Finance Pool schema and models (Step 2 of the approved build order).

### 2026-11-26 — Store Expense Business Day — VERIFIED (test level)
- `php artisan test` ExpenseBusinessDayTest + StoreExpenseTest + StoreExpensesHttpTest (user-run): 17 passed / 77 assertions / 0 failed. git diff --check clean. RecordStoreExpense now uses StoreBusinessDay (Lagos). Backup /tmp/RecordStoreExpense.php.*.unitE4.bak; scripts/ not for staging.
- Next: Finance Pool Step 2 schema, presented for approval: store_pool_cycles, store_pool_cycle_days, store_pools, store_pool_shares, store_reserve_entries; staff_wallet_entries gains store_pool_share_id (unique) and type store_bonus. Defaults: a day counts when its record is closed and on or after pool_cutover_date; first cycle starts at the first such day; reserve credited at finalization.
- Awaiting CONTINUE. No code changed.

### 2026-11-26 — Store Finance Pool Step 2: Conventions Read, Migrations Still Needed
- User-run output: StaffWalletEntry and StoreRemittance models seen (append-only hooks confirmed); migrate:status tail shows batch 61 ran. The three migration files were listed but not shown, so the wallet type column kind (string or enum) is unknown.
- Requested: contents of the staff_wallet_entries create migration, the procurement_offer_id migration and the store_remittances migration. No code changed.

### 2026-11-26 — Store Finance Pool Step 2 (Schema): VERIFIED (test level)
- User-run: migrate DONE (2026_11_26_120000); StorePoolSchemaTest + StoreRemittanceSchemaTest 21 passed / 47 assertions; tests/Feature/Earnings + tests/Feature/Stores 458 passed / 1806 assertions / 0 failed. git diff --check result not visible in the output.
- Terminal echo of heredocs was garbled; file contents not re-read. git status requested to confirm the files exist.
- Step 3 (cycle builder and metrics, read-only) design presented; open decisions: collected-share margin, active sales day, collection ratio, on-time remittance, activity points. Files requested: StoreDashboardMetrics, StoreStaff, StockSale, StockSaleItem, StockSalePayment.
- Uncommitted: Unit E, expense day fix, dashboard rebuild, pool schema. Commit in separate commits.

### 2026-11-26 — Finance Pool Step 3: Inputs Read, Decisions Pending
- git status: pool files present; StoreDashboardMetrics, StoreCashMetrics, StoreStockAccountability and StoreDashboardTest are still untracked (commit before building on them).
- Read: StoreDashboardMetrics (reusable revenue, collections, COGS, operating expenses), StoreStaff (starts_at/ends_at give presence days), sale/payment/expense models (created_by, received_by, recorded_by give per-person activity). Gap: no collected-share margin yet.
- Pending: five metric decisions (defaults proposed) and StoreCashMetrics for the remittance component. No code changed.

### 2026-11-26 — Finance Pool Step 3: Cycle Builder and Calculator — IMPLEMENTED (not yet verified)
- Commits (user-run): 6dace8b dashboard rebuild; 33b211d expense business day; 43d12af pool schema. Push state unconfirmed.
- Added StorePoolCycleBuilder (next N closed days on/after pool_cutover_date, skipping days in saved cycles) and StorePoolCalculator (collected-share margin capped at 1, net profit, capped amount, performance factor 40/30/20/10, pool, 30% reserve, hold reasons). Read-only; writes nothing. Files written by shell script, not pasted.
- Decisions: on-time remittance deadline = end of (business date + flag days - 1), matching the overdue rule; stock-balanced is current-state (accountability has no as-at mode); staff points and assistant cap moved to Step 4 (90% assistant cap unconfirmed).
- Pending: lint, tests, Stores folder run.

### 2026-11-26 — Finance Pool Step 3: Cycle Builder and Calculator — VERIFIED (focused)
- `php artisan test tests/Feature/Stores/StorePoolCalculatorTest.php` (user-run): 14 passed / 46 assertions. First run failed on a helper named result() clashing with PHPUnit's final TestCase::result(); renamed to poolResult() (test only, no application change).
- Verified: cycle chunking (5 days not ready, 6 ready), saved-cycle skip, cutover date, unclosed-day hold, incomplete-cycle rejection, zero pool, collected-share ratio and cap at 1, pool cap 15,000, factor weights and split (200.01 / 60.00 / 140.01), stock-variance hold, rejected and late remittances not on time, Lagos sales days.
- Not covered: remittance_overdue hold reason; stock-balanced is current-state only.
- Next: Step 4 (staff allocation: points, coordinator 1.5, 40% ceiling, assistant cap 90% pending confirmation), then Step 5 finalization.

### 2026-11-26 — Finance Pool Step 4: Allocator — IMPLEMENTED (not yet verified)
- Confirmed store_expenses recorder column is recorded_by. Step 4 defaults accepted: activity counted for eligible staff on assigned days only; end day inclusive; sole-coordinator excess to reserve; inactive staff flagged (Step 5 holds); ceiling per coordinator; assistant cap 90% (config stores.pool_assistant_cap).
- Added StorePoolAllocator (read-only: score 0.7 base + 0.3 activity, assistant cap, coordinator ceiling with redistribution, largest-remainder cents) and StorePoolAllocatorTest (11 tests). Files written by script. Results pending.
- Next: Step 5 finalization (persist cycle, days, pool, shares, store_bonus wallet entries, reserve ledger entry incl. ceiling excess).

### 2026-11-26 — Finance Pool Step 4: Allocator — VERIFIED (focused)
- `php artisan test tests/Feature/Stores/StorePoolAllocatorTest.php` (user-run): 11 passed / 35 assertions. Config key stores.pool_assistant_cap added (default 0.90).
- Verified: incomplete cycle rejected; no staff held (no_eligible_staff); sole coordinator capped at 40% of pool with excess to reserve; 1.5:1:1 split; busy assistant capped at 90% (368.42 / 331.58); ceiling redistribution to assistants; mid-cycle coordinator change; ended assignments ineligible; remainder cents to lowest user id, sums exact; inactive flagged; activity outside assigned days ignored.
- Not covered: several coordinators with ceiling hit on one; tie-break between equal fractions across mixed roles.
- Next: Step 5 finalization.

### 2026-11-26 — Finance Pool Step 5: Finalization — VERIFIED (focused)
- `php artisan test tests/Feature/Stores/FinalizeStorePoolTest.php` (user-run): 10 passed / 31 assertions.
- Verified: pool, shares, store_bonus wallet entries (80.00 / 60.01) and pool_reserve entry written; sole-coordinator excess to pool_excess; snapshot flags beneficiary finalizer; finalized days not reused; incomplete cycle refused; no staff and inactive staff return a hold and write nothing; zero pool finalizes with no entries; unauthorized and inactive actors refused.
- Not covered: concurrent finalization (lock only); permission not yet seeded in RbacSeeder.
- Allocator commit 9c82de2. Next: seed stores.pools.finalize (finance, admin) + RbacTest list, then route/policy/UI for finalize, then reserve spend.

### 2026-11-26 — Finance Pool: Permission stores.pools.finalize Seeded (pending verification)
- Added by script: definition (copied from stores.remittances.review block), grants at the two roles that hold remittances.review (expected admin and finance; confirm in diff), RbacTest list entry. Backups in /tmp/*.pools.bak. RbacSeeder re-run on dev. Test result pending.
- Deployment: run RbacSeeder on every environment.
- Next: StorePoolPolicy, preview screen (calculator + allocator + hold reasons), Finalize modal with spinner.

### 2026-11-26 — Finance Pool Step 6: Policy Started
- Grant check (user-run tinker): stores.pools.finalize held by super-admin, admin, finance. RbacTest 15 passed / 140 assertions.
- Added StorePoolPolicy (view: finalizers or the store's active coordinator; finalize: active user, active store, permission) and StorePoolPolicyTest (5). Results pending.
- Next: StorePoolController (preview + finalize), routes, Blade view with finalize modal and spinner, HTTP tests, history list. View conventions requested.

### 2026-11-26 — Finance Pool Step 6: Policy VERIFIED
- `StorePoolPolicyTest` (user-run): 5 passed / 9 assertions. Seeder commit was a no-op (already committed earlier); branch 7 commits ahead of origin.
- Committing FinalizeStorePool, FinalizeStorePoolTest, StorePoolPolicy, StorePoolPolicyTest together.
- Next: StorePoolController, routes, view with finalize modal and spinner, HTTP tests. Modal/spinner markup conventions still to be read.

### 2026-11-26 — Store Finance Pool Step 6: Preview, Finalize and History Screen — VERIFIED (test level)
- Added StorePoolController (show, finalize), routes stores.pool.show (GET /stores/{store}/pool) and stores.pool.finalize (POST), view stores/pool/show.blade.php, resources/js/stores/pool.js (dialog open/close), and a "Pool" link on the store page gated by StorePoolPolicy::view.
- The page uses the same cycle builder, calculator and allocator as FinalizeStorePool, so the preview matches what finalizing writes. It shows the cycle, the net profit and pool figures, the performance factor breakdown, the staff allocation preview with inactive flags, unclosed days, hold reasons, and finalized history (last 10).
- The Finalize button and modal (data-submit-spinner) appear only for finalizers when the cycle is ready and there are no hold reasons. Coordinators can view but not finalize; assistants and outsiders get 403. A held pool redirects back with an error and writes nothing; an incomplete cycle returns the action's cycle validation error.
- `php artisan test tests/Feature/Stores/StorePoolHttpTest.php` (user-run): 10 passed / 52 assertions. `php artisan test tests/Feature/Stores tests/Feature/RbacTest.php`: 313 passed / 1245 assertions / 0 failed. view:cache and npm run build clean; git diff --check clean.
- Not verified: browser walkthrough (not-ready, held and ready stores; finalize modal and spinner); full suite since the pool work; route:list output.
- Not built: reserve spend screen (finance/admin spend from the reserve with a reason; ledger entries exist, no UI), history beyond the last 10, any link from the finance dashboard.
- Open: unclosed 20 Nov and the 45,600 opening shortfall on 22 Nov (cause unknown); Mailtrap rate limit on queued mail; Meta template approval; git push credential (branch is ahead of origin).
- Next: commit, browser verification on dev data (finalize only deliberately, it credits real wallets), then reserve spend design.

### 2026-11-26 — Store Daily Cash: Cash Gap Diagnosis, Lagos Day, Late Close — VERIFIED (test level)
- Diagnosis (store 1, read-only): 20 Nov was opened 11:59 and never closed; no screen could close it after midnight. 21 Nov has no record and no activity. 22 Nov opened at 99,200 (cash 2,000 / bank 97,200) against an expected 144,800 from the 20 Nov opening, collections and expense, a gap of 45,600. At least 71,400 appears to have moved from cash to bank, which the system cannot record; the remaining 45,600 left with no record (inferred; cause unconfirmed). 22 and 23 Nov reconcile on totals. The 23 Nov bank remittance of 75,800 was rejected as not received and is still owed.
- The three existing remittance rows show submitted_at exactly one hour after reviewed_at. SubmitStoreRemittance writes plain now() and no other code writes the column, so these rows look hand-edited during testing (inferred). No code change.
- Root cause found: StoreDailyCashController::open and close used UTC today() and close could only act on today's record. Both now use StoreBusinessDay (Lagos). StoreController::show and the store page heading also use it.
- Added: migration 2026_11_26_150000 (closed_at, closed_late, close_note), closed_at stamped on normal close, CloseUnclosedStoreDay (active coordinator only; counted cash and bank, reason 10-500 chars; earlier days only; flagged closed_late), route stores.daily-cash.close-past, and an "Earlier days not closed" panel on the store page for the coordinator.
- `php artisan test tests/Feature/Stores/StoreLateCloseTest.php tests/Feature/Stores/StoreDailyCashTest.php` (user-run): 19 passed / 106 assertions. `php artisan test tests/Feature/Stores` earlier in the unit: 307 passed / 1141 assertions.
- Config: STORE_POOL_CUTOVER_DATE=2026-11-22 set in .env (local only; set it on every environment).
- Not verified: browser walkthrough of the panel; 20 Nov not yet closed (needs the coordinator's counted figures); full suite.
- Not built: refusing a new opening while an earlier day is unclosed (deliberately deferred until 20 Nov is closed); admin resolution permission stores.cash.resolve (only if the coordinator route proves insufficient); a cash/bank transfer record.
- Open: the 45,600 and the cash-to-bank movement need an explanation from the coordinator or finance; the rejected 75,800 bank remittance is still owed.
- Next: close 20 Nov in the browser with real counts, then add the opening block.

### 2026-11-26 — Store Daily Cash: Opening Blocked While an Earlier Day Is Unclosed — IMPLEMENTED
- StoreDailyCashController::open refuses (error on opening_cash, naming the dates) when the store has any earlier day with closed_by null. Other stores' days and already-closed days do not block. Check runs inside the store-locked transaction.
- User reports 20 Nov for store 1 was closed through the earlier-days panel (browser step; counted figures and reason were entered by the user, not recorded here).
- Tests added to StoreLateCloseTest: refused while unclosed, allowed after closing, other store ignored, closed earlier days ignored. Results to be recorded from the run.
- Open: the 45,600 and cash-to-bank movement explanation; rejected 75,800 bank remittance still owed; pool first cycle starts 22 Nov (STORE_POOL_CUTOVER_DATE, local .env only).
- Next: full suite and pushes (credential issue), pool browser walkthrough, then reserve spend.

### 2026-11-26 — Store Daily Cash: Opening Blocked While an Earlier Day Is Unclosed — VERIFIED (test level)
- StoreDailyCashController::open refuses (error on opening_cash, naming the dates) when the store has any earlier day with closed_by null. Other stores' days and already-closed days do not block. The check runs inside the store-locked transaction.
- User reports 20 Nov for store 1 was closed through the earlier-days panel (counted figures and reason entered by the user, not recorded here).
- Tests added to StoreLateCloseTest: refused while unclosed, allowed after closing, other store ignored, closed earlier days ignored.
- Full suite run in two shards (`php -d memory_limit=1G vendor/bin/pest --shard=N/2`): shard 2 of 2 = 715 passed / 2724 assertions (67 of 134 files). Shard 1 reported green by the user; its totals were not supplied. The focused run of the two daily-cash test files was not pasted.
- Open: the 45,600 and cash-to-bank explanation; rejected 75,800 bank remittance still owed; pool first cycle starts 22 Nov (STORE_POOL_CUTOVER_DATE, local .env only; set it on production); push blocked by the git credential issue.
- Next: reserve spend design (awaiting decisions), pool browser walkthrough.

### 2026-11-26 — Store Reserve Spend and Reversal — VERIFIED (test level)
- Added permission stores.reserve.spend (admin, finance; super-admin automatic), SpendStoreReserve, ReverseStoreReserveSpend, StorePoolPolicy spendReserve/reverseReserve, StoreReserveEntry::exactBalanceFor (bcmath), controller methods, routes stores.pool.reserve.spend and stores.pool.reserve.reverse, Reserve section and dialogs on the pool page, pool.js rewrite.
- Rules: store row locked, balance never below zero, reason 10-500 chars, active store required to spend (reversal allowed on inactive), staff of the store cannot spend or reverse, reversal once only (DB unique key), only spends reversible, entries append-only.
- `php artisan test` StoreReserveHttpTest + StoreReserveSpendTest + StorePoolHttpTest + StorePoolPolicyTest: 40 passed / 125 assertions. RbacTest 15 passed / 141 assertions.
- Not verified: browser walkthrough, full suite. Uncommitted.
- Deployment: run RbacSeeder on every environment.
### 2026-11-26 — Store Reserve Spend and Reversal — COMMITTED
- Commit 3b8ef84 (12 files). Permission stores.reserve.spend (admin, finance; super-admin automatic), SpendStoreReserve, ReverseStoreReserveSpend, StorePoolPolicy spendReserve/reverseReserve, StoreReserveEntry::exactBalanceFor (bcmath), controller methods, routes stores.pool.reserve.spend and stores.pool.reserve.reverse, Reserve section and dialogs on the pool page, pool.js rewrite.
- Rules: store row locked; balance never below zero; reason 10-500 chars; active store required to spend (reversal allowed on inactive); staff of the store cannot spend or reverse; reversal once only (DB unique key); only spends reversible; entries append-only.
- Tests: StoreReserveSpendTest 15, StoreReserveHttpTest 10, with StorePoolHttpTest and StorePoolPolicyTest 40 passed / 125 assertions. RbacTest 15 passed / 141. Full suite (two Pest shards, memory_limit=1G): 1324 passed / 0 failed / 4982 assertions (shard 2 derived from the combined total).
- Not verified: browser walkthrough (spend, reverse, overdraft reopen, coordinator read-only view, narrow window); git diff --check.
- Uncommitted, not part of this unit: store-remittances/review.blade.php, stores/remittances/index.blade.php, scripts/build-release.sh; untracked scripts/diag_store_cash.php, scripts/run_suite_sharded.sh.
- Deployment: run RbacSeeder on every environment; set STORE_POOL_CUTOVER_DATE on production.
- Unpushed: credential issue open.

### 2026-11-26 — Store Remittance Screens Restyle — COMMITTED
- Commit f7fd3f5: store-remittances/review.blade.php and stores/remittances/index.blade.php restyled (hero banner, section cards, icons, cash/bank colour coding). Presentation only: ids, form field names, data-* hooks and routes unchanged (checked by diffing changed id/name/data/route lines).
- `php artisan test tests/Feature/Stores --filter=Remittance`: 61 passed / 132 assertions. view:cache and npm run build clean.
- Reverted an accidental blank line before the shebang in scripts/build-release.sh.
- Not verified: browser walkthrough (submit, queue, confirm, reject, phone width); git diff --check. Both views lost their trailing newline.
- Unpushed: credential issue open.

### 2026-11-26 — Store Dashboard: Additional Charts — DESIGN PRESENTED
- Requested: more dashboard charts: per-item available stock, selling-rate comparison, other visualizations.
- Proposed 12 charts: 6 from existing view data (receivables age, expenses by category, payment methods, margin by unit, stock value by category, expected vs counted cash) and 6 needing a read-only metrics extension (per-item availability, sell rate and sell-through, days of cover, revenue/collections/expenses trend, sales by weekday, revenue by category).
- Rules: units never mixed (unit selector), Lagos days, top 15 items plus Others.
- Status: DESIGN ONLY, awaiting CONTINUE/IMPROVE/REDO. No code changed.
- Also recorded: log CURRENT STATE header is stale; two log files differ only by case.

### 2026-11-27 — Store Dashboard Additional Charts — VERIFIED (test level and browser, user-reported)
- Added pie, doughnut and bar charts inside their dashboard sections. Phase 1 only: every chart reshapes data the dashboard already computes, and no metric definition changed.
- Added app/Support/Stores/StoreDashboardCharts (pure reshaping class), stores/partials/chart.blade.php, and a generic chart factory in resources/js/stores/dashboard.js (bar, horizontal, stacked, pie, doughnut). The revenue and collections charts keep their old behaviour. The controller passes `charts`.
- Charts: remitted vs expected (doughnut), counted close vs remitted by day, expected vs counted by day, expenses by category, expense type split, payment methods, receivables by age, revenue/cost/margin by unit, top items by revenue, stock value by category, and per-unit stock comparison and movement mix. Stock charts are one per unit (units never mixed), top 15 plus "Others". Pie slices are capped at 6 plus "Other".
- Remittance arithmetic confirmed from StoreCashMetrics: still_to_submit = (closing − confirmed) − pending, floored at 0, so the three slices partition the counted close. The over-remitted case is flagged with a note.
- Tests (user-run): StoreDashboardChartsTest 8 passed / 27 assertions; StoreDashboardTest 9 passed / 40; StoreDashboardChartsRenderTest 3 passed / 6. npm run build and view:cache clean. Browser check reported passing by the user; per-chart and phone-width details were not itemised.
- Commit: commands supplied, but the commit has not been reported. Treat as uncommitted until confirmed.
- Not verified: the full suite since this unit.
- Phase 2 charts (trends, weekday sales, sell-through, days of cover) need a metrics extension and remain future scope.

### 2026-11-27 — Store Page "View Sales" Button — SCRIPT SUPPLIED (not confirmed applied)
- A button after "View stock" in the primary action row of stores/show.blade.php; the grid changes to 2 columns on phones and 4 from sm up. Route stores.sales.index. Edit supplied via an anchored Python script.
- Whether it was applied, and whether the sales page rejects any user who can see the store page, are unconfirmed. Browser check pending.

### 2026-11-27 — SCOPE CHANGE: Store Credit and Debt Management — DESIGN RECORDED (no code)
Two separate systems, per user clarification.
- CREDITS = people who owe the store. Sources: (a) outstanding sale balances (derived live from sales minus payments, tips excluded; no second ledger), (b) cash credit offers advanced to a person, with or without commission.
- DEBTS = people the store owes (suppliers, lenders, others). A register of payables with a payment ledger.

Credit rules (user-confirmed)
- Store cap: ₦150,000. Cap used = unpaid sale balances + outstanding cash credit + approved-but-undispatched offers (this reading of the cap was proposed by me; the user's later answers are consistent with it but did not restate it).
- Once the cap is reached, no further credit of any kind: new cash offers are refused, and a new sale must be paid in full at recording. Below the cap, a part-paid sale is allowed only if its unpaid balance fits the remaining room. Payments on existing sales are never blocked.
- The ₦50,000 limit is total outstanding per person, matched by phone number, and applies to cash offers only, not to sales.
- Commission is optional and a percentage only. It is added to the repayable amount and shown to the person before consent. Amounts are snapshotted at creation; the cap counts the principal.
- Approved-but-undispatched offers count against the cap from creation, released on rejection or expiry.
- Coordinator (or assistant) creates an offer; admin or super admin approves and dispatches. Dispatch requires an uploaded receipt image and the person's receiving account.
- Offer email goes to the person first. The person supplies full name, phone, current address and account details, and ticks consent. The offer page shows only the checkbox and a link to a separate terms page, which states that legal action may be pursued if the agreed date is missed. Consent stores terms version, time and IP. The user will write the terms; the page will carry a clearly marked placeholder that must be replaced before go-live.
- Deadline is collected on the offer. The link expires after 3 days and can be resent.
- All active admins and super admins are notified by email when an offer is created.
- Nobody approves or dispatches an offer for a store where they are active staff.
- Credit repayments ADD to the day's expected cash or bank in the reconciliation: opening + collections + credit repayments + funds confirmed after opening − expenses. They are recorded with a method, stamped now(), and need today's open business day. They are not sales revenue and will be shown as their own line.
- Dispatched money is assumed to come from outside store cash, so it has no daily-cash effect. NOT YET CONFIRMED by the user.

Debt rules (user-confirmed)
- The store coordinator records debts and records debt payments.
- Debt fields: full name or nickname, phone, account details (account number encrypted), amount owed, optional due date.
- Debt payments come from outside the store and are recorded against the debt only. They do NOT touch the daily cash record: any money the store pays out is already recorded as an expense, so linking them would double count. A payment may carry an optional receipt image. The balance is derived from the append-only payment ledger.

Existing code findings
- StockSale is immutable and has payments(); sale balance = total − sum(payments.amount). RecordStockSale takes an initial payment in the same transaction and requires a customer for any unpaid or part-paid sale. It needs a locked cap check using the shared calculator. That edit touches verified code and is planned as its own unit.
- StoreFundAssignment is the template for the offer lifecycle (status constants, approve/dispatch actors, events table). config/banks.php and the encrypted account-number cast (StaffPayoutAccount) are reusable. Hashed-token links follow MeasurementLink; the offer mail will be queued and rate-limited per the earlier Mailtrap finding rather than copying the unqueued mailable.
- StoreCashMetrics::reconciliation will gain a credit-repayment term.

Planned order: (1) credits schema and models, (2) permissions and policies, (3) shared cap calculator, (4) sales cap enforcement, (5) offer create + email + admin notification, (6) public consent page, (7) approve and dispatch with receipt, (8) repayments plus the reconciliation change, (9) debts schema, register and payments, (10) overview page and browser checks. Caps (150000, 50000) and the 3-day expiry go in config/stores.php.
Open: historical stores already over the cap would be blocked from new credit until they pay down (user has not objected); money source of dispatch; terms text.
Status: DESIGN ONLY. No code changed.

### 2026-11-27 — Store Credit Step 1: Schema — VERIFIED (test level)
Added store_credit_offers, store_credit_events and store_credit_repayments (migration 2026_11_27_100000) and the credit config keys. StoreCreditSchemaTest: 5 passed / 11 assertions. Migration status on MySQL: pending. Decision: dispatched money is paid from outside store cash, so it has no daily-cash effect. Debt tables are Step 9. Models were pasted before the schema was approved; model behaviour is untested.
### 2026-11-27 — Store Credit Step 1: Schema — VERIFIED (MySQL)
The migration 2026_11_27_100000 ran (37s). db:table confirmed columns, the composite foreign key, the unique token_hash and the lookup indexes. StoreCreditSchemaTest: 5 passed / 11 assertions. Models are still untested.

### 2026-11-27 — Store Credit Step 3: Cap Calculator — VERIFIED (test level)
StoreCreditCapCalculator is read-only and uses bcmath. StoreCreditCapCalculatorTest: 11 passed / 24 assertions. Defaults still unconfirmed by the user: proportional release on repayment, and the per-person limit matched across all stores on principal. Nothing touches RecordStockSale yet.

### 2026-11-27 — Store Credit Step 4: Cap Enforced in Sales — IMPLEMENTED; existing sales suite VERIFIED
RecordStockSale now checks the unpaid balance against the remaining credit room inside the locked transaction, just before the sale is created. The existing sales tests passed unchanged: 56 passed / 188 assertions. SaleCreditCapTest (5 tests): results pending. Out of scope: the sale form's "remaining credit room" hint, and RecordStockSalePayment, which is unchanged because payments never add credit.

### 2026-11-27 — Store Credit Step 4: Cap Enforced in Sales — VERIFIED (test level)
RecordStockSale checks the unpaid balance against the remaining credit room inside the locked transaction, before the sale is created. SaleCreditCapTest: 5 passed / 7 assertions. The existing sales suite (6 files) passed unchanged: 56 passed / 188 assertions. Not done: the sale form's "remaining credit room" hint.

###  2026-11-28 — Store Credit Step 5b: Offer Notifications — VERIFIED (test level)
StoreCreditOfferNotificationTest: 7 passed / 21 assertions (a fixture that enrolled two coordinators in one store was fixed in the test). StoreCreditOfferCreateTest: 9 passed / 49 assertions.
Step 5c (implemented, not verified): ResendStoreCreditOffer (new token, clears last_sent_at, event), CancelStoreCreditOffer (reason, link killed, event), StoreCreditController, four routes inside the authenticated group, and a credit page with the cap summary, a create form, an offers list, resend, and per-offer cancel dialogs (reusing the existing data-open-dialog handlers). Not done: the "Credit" link on the store page, and reopening the cancel dialog on a validation error.

###  2026-11-28 — Store Credit Step 5c: Verified; Wider Regression Run
StoreCreditHttpTest: 9 passed / 56 assertions, and the Credit link was added to the store page. The wider run (tests/Feature/Stores, tests/Feature/Stock, RbacTest): 565 passed / 1 failed / 2,322 assertions. The one failure was the new link test, which assumed a credit-only manager can open the store page; they cannot (StorePolicy::view). Fixed in the test only; re-run pending.
Known gap: finance (stores.credit.view without stores.manage) has no click-through to the credit page. Step 10's cross-store overview will cover it.

### 2026-11-28 — Store Credit Step 6 (partial): Terms Page — IMPLEMENTED (not verified)
Added the public terms page at /credit-offers/terms with config-driven late charge (default 5% per 30 days after 3 grace days) and a draft notice while the version starts with draft or placeholder. The terms are a draft pending lawyer review. Not built: late-charge calculation, the offer page, the resolver and the submit action.

###  2026-11-28 — Store Credit Step 6: Terms Page — VERIFIED (test level)
StoreCreditTermsPageTest: 3 passed / 13 assertions. The terms are a draft pending lawyer review.
Step 6a — implemented, not verified: added ResolveStoreCreditOffer, SubmitStoreCreditOffer (store then offer lock, re-checks status, expiry and both limits excluding the offer, encrypted account number, consent version, time and IP, a submitted event), PublicStoreCreditOfferController, three public views, and the live offer routes (30 a minute to view, 5 a minute to submit). Added a production guard that refuses offers while the terms version starts with draft or placeholder.
Known gaps: no notice to admins on submission (6b), no approve or dispatch (Step 7), no late-charge calculation, and bank_code has no bank name column (derived from config/banks.php).

### 2026-11-28 — Store Credit Step 6a: Public Offer Page — VERIFIED (test level)
Added the resolver, the submit action, the public controller, three views, the live routes (30 a minute to view, 5 a minute to submit) and the production guard on draft terms. The whole credit suite: 75 passed / 338 assertions. Two test defects were fixed (the submit throttle tripped by six posts in one test, and the terms test lacking RefreshDatabase).
Known gaps: no throttle test, the terms are a draft pending lawyer review, and no browser walkthrough yet.

### 2026-11-28 — Store Credit Step 6b: Submission Notice — VERIFIED (test level)
A successful submission queues a "ready for approval" notice to the eligible admins. The email shows the bank name with the last four digits and never the full account number, address or link. A queue failure does not undo the submission. The whole credit suite: 80 passed / 359 assertions.

### 2026-11-28 — Store Credit Step 7a/7b: Approve, Reject and Dispatch — IMPLEMENTED (not verified)
Added ApproveStoreCreditOffer (store then offer lock, re-checks both limits), RejectStoreCreditOffer (reason, link killed, cap freed) and DispatchStoreCreditOffer (receipt image stored privately under a UUID name with the extension from the detected type, deleted again on failure, account snapshot without the full number, no daily-cash effect). All three use the existing policy, so the own-store block and the status gates apply. Not built: the screen (7c), the receipt download route, repayments (Step 8) and the reconciliation change.

### 2026-11-28 — Store Credit Step 7a/7b: Approve, Reject and Dispatch — VERIFIED (test level)
ApproveStoreCreditOffer, RejectStoreCreditOffer and DispatchStoreCreditOffer (receipt stored privately under a UUID name, account snapshot without the full number). A model defect was fixed: dispatch_account_snapshot lacked an array cast. The whole credit suite: 91 passed / 411 assertions.

### 2026-11-28 — Store Credit Step 8a: Repayment Action — IMPLEMENTED (not verified)
Added RecordStoreCreditRepayment: it validates the amount and method, locks the store, then the offer, then today's open day, authorizes through recordRepayment, refuses more than the outstanding balance, writes the repayment and a repayment event, and settles the offer when the balance reaches zero. The cap releases in proportion through the existing calculator. Not done: the reconciliation change, the page button and dialog, and the route (8b).

### 
### 2026-11-28 — Store Credit Steps 2, 7c and 8a: Reconciled and Verified
- Step 2 confirmed built from git status and the earlier logs: StoreCreditOfferPolicy (not StoreCreditPolicy), permissions stores.credit.manage and stores.credit.view, StoreCreditOfferPolicyTest and the RbacTest list. Defaults accepted by the user: proportional cap release, per-person limit across all stores, coordinator and assistant may record repayments, coordinator-only debts, finance read-only.
- Step 7c present but not previously logged: StoreCreditAdminController, routes store-credit.manage.* (index, approve, reject, dispatch, receipt), StoreCreditAdminHttpTest. Not verified in this entry.
- Step 8a VERIFIED: `php artisan test tests/Feature/Stores/StoreCreditRepaymentTest.php` 10 passed / 58 assertions. First run failed on a test helper named setup() clashing with TestCase::setUp(); renamed to scenario() (test only, no application change).
- Step 8b started: StoreCashMetrics::reconciliation now adds credit repayments (cash/bank) to expected balances and exposes credit_repayments_cash and credit_repayments_bank row keys. Existing dashboard tests green (12 passed / 46 assertions). Not yet covered: a reconciliation test with a repayment, the dashboard line, and the repayment route, dialog and HTTP tests.
- Nothing in the credit module is committed; HEAD is 141029f. Push still blocked by the credential issue.

### 2026-11-28 — Store Credit Step 8b: Repayments in Reconciliation and UI — VERIFIED (test level)
- StoreCashMetrics::reconciliation adds credit repayments (cash/bank) to expected balances; row keys credit_repayments_cash/bank. Dashboard shows "+ Credit repaid" (mobile and desktop). No colspan dependency found.
- Added route stores.credit.repay, StoreCreditController::repay, repayment dialog and outstanding balance on the credit page.
- `php artisan test tests/Feature/Stores --filter="Credit|Dashboard"`: 137 passed / 628 assertions (user-run), including StoreCreditReconciliationTest (3 / 13), StoreCreditRepayHttpTest (8 / 29) and StoreCreditRepaymentTest (10 / 58).
- Dialog reopen after a validation error (repay and cancel) added via data-reopen; its tests were run next (result below).
- Not verified: browser walkthrough (record repayment, close day, variance 0.00, dashboard column); full suite since the credit module; the public offer page in a browser.
- Open: Step 9 debts (schema, register, payments), Step 10 overview, late-charge calculation, terms text still a draft, sale form "credit room left" hint, finance click-through.
- Commit: staged explicitly (no scripts/); hash to be recorded.

### 2026-11-28 — Store Credit Module Committed
- Commit c7d3b92 (60 files, 6442 insertions): credit offers, consent, approval, dispatch, repayments, reconciliation, store page Credit link and View sales button. Staged explicitly; scripts/ and unrelated views (layouts/app, stores/index, stores/pool/show, deploy-server.sh) left out. Staged routes and config diff checked: credit-only.
- Full suite since the module: not yet run. Push blocked by the credential issue.
- Next: Step 9 debts (design presented).

### 2026-11-28 — Full Suite After Store Credit Commit: VERIFIED
- `php -d memory_limit=1G vendor/bin/pest --shard=1/2` (user-run): 775 passed / 2989 assertions (78 of 155 files, 53.27s). Shard 2: 690 passed / 2607 assertions. Combined 1465 passed / 5596 assertions / 0 failed, at commit c7d3b92.
- Push still blocked by the credential issue.

### 2026-11-28 — Store Debts (Step 9): DESIGN APPROVED (all seven defaults)
- Payables register: store_debts, store_debt_payments (append-only), store_debt_events (append-only). Active coordinator only records debts, records payments and cancels. Amount fixed at creation; correction is cancel-and-rerecord (reason 10-500 chars, only while open with no payments); no top-ups.
- Payments stamped now(), no backdating, no open business day needed, no daily-cash link (no store_daily_cash_record_id by design). Optional receipt image (JPG/PNG/WebP, 5 MB, private disk, UUID name). Final payment settles the debt in the same transaction; payment cannot exceed the outstanding balance.
- Creditor account details optional (account number encrypted). Viewing reuses stores.credit.view and stores.credit.manage (no new permission). Deactivating a store with open debts is not blocked. Debts never count against the credit cap.
- Build order: schema and test, models, policy, actions, controller/routes/page, HTTP tests, browser walkthrough. Nothing built yet.

### 2026-11-28 — TROUBLESHOOT: Credit Screens Unreachable — Sidebar Link Added (pending test)
- SYMPTOM: approve, dispatch and repayment controls not visible. ROOT CAUSE: no navigation link to /store-credit (grep of nav-links and app layout found none); the page was reachable only by URL. Dialog script is loaded (stores/pool.js imported in app.js, line 525), so that cause is ruled out.
- Offer 1 (store 1) is already dispatched, so approve and dispatch worked. Repayment button shows only to an active coordinator or assistant of that store (store 1: Jonah Uche coordinator, John Best assistant; Uk Ben and Hannah Jasper have ended assignments) on /stores/1/credit, by design.
- Fix: "Store Credit" entry after Stores in layouts/partials/nav-links.blade.php, gated by StoreCreditOfferPolicy viewAny. StoreCreditNavLinkTest added; results to be recorded.
- Not verified: browser walkthrough (admin sidebar link, repayment as store staff, day close with variance 0.00).

### 2026-11-28 — Store Credit Sidebar Link — VERIFIED (test level)
- "Store Credit" entry added after Stores in layouts/partials/nav-links.blade.php (line 28), gated by StoreCreditOfferPolicy viewAny. StoreCreditNavLinkTest: 1 passed / 6 assertions. Browser check not reported.
- Still missing: a register of everyone who owes the store, an offer detail page with the repayment history, and an obvious repayment path for store staff. Design presented; Step 9 (debts) paused.

### 2026-11-28 — Store Credit Tracking Interface: DESIGN APPROVED; Register Class Written (not verified)
- Scope: manager/finance register of cash credit owed (people, totals, overdue, search, store filter), offer detail page with repayment ledger and running balance, store-staff "Owed to us" section and sidebar link, part-paid sale balances as a separate section. Defaults accepted: repayments stay with store staff (managers and finance view-only); addresses hidden from finance viewers; overdue shown as "N days overdue" with no automatic late charge. No schema change.
- Found: the admin page /store-credit currently shows the address to anyone who can open it; it needs a viewPersonalDetails gate (planned with the view work). "My Store" sidebar row already exists and is the pattern for the staff link.
- Step 1 written: App\Support\Stores\StoreCreditRegister (read-only, bcmath, Lagos-day overdue) and StoreCreditRegisterTest (10 tests). Results pending.
- Next: register tab and routes, offer detail page, staff section and sidebar link, browser walkthrough. Step 9 debts remains paused (migration and schema test drafted, not applied).

### 2026-11-28 — Store Credit Register Class VERIFIED; Tracking Interface Built (tests pending)
- StoreCreditRegisterTest: 10 passed / 27 assertions (user-run). The first run's 10 failures were only because the test ran before StoreCreditRegister.php existed.
- Built (script scripts/credit_tracking_ui.py, plus detail view and tests): "Owed to us" tab on /store-credit (totals, overdue, search, store filter, links to a ledger page), offer detail page store-credit/{offer} with repayment ledger and running balance, StoreCreditOfferPolicy::viewPersonalDetails (address hidden from finance viewers, also applied on the approvals tabs), my-store/credit redirect and a "Credit" sidebar link for store staff. StoreCreditTrackingTest (7 tests): results pending.
- Decision pending from the user: admins recording repayments. As built (option A), repayments stay with store staff because a repayment posts to the store's open business day and changes expected cash or bank; option B would record admin repayments outside store cash with a new column and migration.
- Not paginated: the register shows every outstanding offer.
- Not verified: browser walkthrough; part-paid sale balances section (not built).
- Step 9 debts remains paused (migration and schema test drafted, not applied).


### 2026-11-28 — Store Credit Step 8b (part 1): Reconciliation — ALREADY PRESENT (committed in c7d3b92)
StoreCashMetrics::reconciliation already adds credit repayments by cash or bank to the expected closing balance and exposes credit_repayments_cash and credit_repayments_bank. The dashboard view already shows the "+ Credit repaid" column. The existing dashboard tests pass (9 tests / 40 assertions). StoreCreditReconciliationTest (5 tests) is added to prove the new term; results pending. An earlier note in this log that the reconciliation was not yet changed was wrong

### 2026-11-28 — Store Credit Step 8b: Reconciliation — VERIFIED (test level)
StoreCashMetrics::reconciliation already adds credit repayments, by cash or bank, to the expected closing balance (committed in c7d3b92). StoreCreditReconciliationTest: 5 passed / 15 assertions. The repay route, the StoreCreditController::repay method, an outstanding-balance display on the credit page and a per-offer repayment ledger in the manager controller were also found already present from c7d3b92. Their test coverage has not been confirmed yet. My earlier notes that these were still to be built were wrong.

### 2026-11-29 — Store Credit: Tracking Tab, Detail Page and Register — VERIFIED (test level) after a test fix
Found uncommitted and previously unlogged: StoreCreditRegister, the owed tab with search and store filters, a per-offer detail page with a running-balance ledger (store-credit.manage.show), a my-store/credit redirect, a staff sidebar link, and their tests. The one failure in StoreCreditTrackingTest was a test defect (a daily record looked up by date string; fixed with whereDate). Wider run before the fix: 651 passed / 1 failed. The store-debt migration is applied (batch 65); no debt models, actions or screens exist yet.
### 2026-11-29 — Store Debts Step 9a: Models, Actions and Policy — VERIFIED (test level)
StoreDebt, StoreDebtPayment and StoreDebtEvent, StoreDebtPolicy, and the actions RecordStoreDebt, RecordStoreDebtPayment and CancelStoreDebt. StoreDebtTest: 14 passed / 92 assertions. Not built: the screen (9b).

### 2026-11-29 — Store Debts Step 9b: Screen — IMPLEMENTED (not verified)
Added StoreDebtController, five routes under stores.debts.*, the /stores/{store}/debts page (summary, record-a-debt form, debts table with payment history and receipt links, payment and cancel dialogs with reopen-on-error through debts.js), an authorized private receipt download, and a "Debts" link on the store page. The coordinator alone sees the form and buttons; assistants, managers and viewers see the list. The full account number never appears; validation errors never flash it. Tests: StoreDebtHttpTest (13) written; results pending.

### 2026-11-29 — Store Debts Step 9b: Screen — IMPLEMENTED (not verified)
Added StoreDebtController, five routes under stores.debts.*, the /stores/{store}/debts page (summary, record-a-debt form, debts table with payment history and receipt links, payment and cancel dialogs with reopen-on-error through debts.js), an authorized private receipt download, and a "Debts" link on the store page. The coordinator alone sees the form and buttons; assistants, managers and viewers see the list. The full account number never appears; validation errors never flash it. Tests: StoreDebtHttpTest (13) written; results pending.
### 2026-11-29 — Store Credit Tracking Test: Intermittent Failure — Cause Found, Fixed in the Test
StoreCreditTrackingTest "the detail page shows the ledger with the running balance" failed about half the time. The cause was the test helper giving each repayment a random paid_at offset (1 to 5 hours ago), so which repayment was earlier varied, and the detail page correctly ordered them by time. An earlier note here that blamed same-second ties, and another that named the wrong test, were wrong. Fixed by passing fixed hours. No application code changed. Re-run pending.
### 2026-11-29 — Store Credit and Debts: Committed
Two commits made, staged by name: credit tracking, then debts. Unrelated working-tree changes were left out. Not done: push (credential issue), the sale form's "remaining credit room" hint, the browser walkthrough and a lawyer's review of the terms.

### 2026-11-29 — Store Credit and Debts: Committed
2a6673f: owed tab, per-offer detail ledger, register and the staff sidebar link. d3299e6: store debts (models, policy, actions, controller, page, receipts, debts.js, migration, tests). Unrelated working-tree changes (layouts/app, stores/index, stores/pool/show, deploy-server.sh, scripts, this log) were left out. Not pushed.

### 2026-11-29 — Sale Form: Remaining Credit Room Hint — IMPLEMENTED (tests pending)
StoreSalesController::create now passes the remaining credit room, and the sale form shows "Credit room left: ₦X. An unpaid balance larger than this will be refused." or "Credit limit reached: this sale must be paid in full." It is information only: RecordStockSale still enforces the limit. Two render tests were added to StoreSalesCreateHttpTest; results pending. Committed work: 2a6673f (credit tracking) and d3299e6 (debts), both unpushed.

### 
### 2026-11-30 — Stock Audit and Stock Dashboard: DESIGN APPROVED (all defaults)
- Requested: per-store stock auditing plus a small stock dashboard with charts. Credit/debts verification (hint tests, full suite) remains pending.
- Due when: 14 days since the last audit (never audited: from the clock start date); half-life, meaning units sold since the last audit are at least 50% of the base quantity (quantity at last audit, or at registration plus additions); or the last audit failed (re-audit due within 3 days).
- Result: expected = ledger balance under lock; shortage = expected - counted; pass if shortage <= 3 (all units); fail otherwise with a required note. A surplus passes and is flagged for review. Quarantine excluded (available stock only).
- Auditors: admin, super-admin and finance via new permission stock.audit; store staff cannot audit their own store. Existing stock's 14-day clock starts at the deployment date.
- Audits are append-only and never adjust the ledger. Planned: stock_audits, StockAuditDue (read-only), RecordStockAudit, audit queue and history page, stock dashboard charts (audit status, shortage by item, pass rate over time, value by category, per-unit availability).
- Out of scope: automatic stock correction, in-transit consignment audit, audit notifications.
- Status: DESIGN ONLY. No code changed.

### 2026-11-30 — Stock Audit Step 1: Schema, Model, Config — IMPLEMENTED (not yet verified)
- Added migration 2026_11_30_100000 (stock_audits: expected, counted, signed variance = counted - expected, tolerance snapshot, result pass/fail, due_reason interval/half_life/after_failure, note, auditor, audited_at, Lagos business_date; composite FK (stock_item_id, store_id) -> stock_levels; append-only), StockAudit model (append-only hooks, passed/isSurplus/shortage helpers), StockItem::audits(), config keys audit_interval_days 14, audit_half_life_ratio 0.5, audit_tolerance 3, audit_after_failure_days 3, audit_clock_start_date, StockAuditSchemaTest (6).
- Finding: StockMovement::TYPE_MANUAL_ADDITION exists but is missing from StockMovement::TYPES; not changed here. Step 2 counts it as an addition.
- Pending: test and MySQL migration output. Deploy: run migrate and set STORE_AUDIT_CLOCK_START_DATE.
- Sale-form hint files are staged but uncommitted and their tests unreported.

### 2026-11-30 — Stock Audit Step 2a: StockAuditDue — IMPLEMENTED (not yet verified)
- Added app/Support/Stores/StockAuditDue.php (read-only; forStore and forItem). Due by interval (14 days from last audit, or from max(stock-level registration, audit_clock_start_date)), half-life (sale_out since the last audit >= ratio x base, base = expected quantity at last audit plus additions since; never audited: all additions ever) and after failure (3 days). Additions = opening_stock, manual_addition, intake, processing_in, consignment_release, consignment_return_in; sold = sale_out only; no available stock and nothing added since the last audit means not due; Lagos days.
- Pending: php -l result, tests (2b; need existing stock test fixtures), MySQL migrate and db:table for stock_audits.

### 2026-11-30 — Stock Audit Step 2b: StockAuditDueTest — WRITTEN (results pending)
- `php -l app/Support/Stores/StockAuditDue.php` clean; git diff --check clean for that file (user-run).
- Added tests/Feature/Stock/StockAuditDueTest.php (14 tests): interval day 13 vs 14, clock start date, pass restarts interval, half-life 49% vs 50%, additions raise the base, never-audited base, sales before the audit ignored, consignment_out not a sale, fail due after 3 days, empty item not due and restocked item due, Lagos day boundary, other-store isolation, forItem null. No store or stock factories exist; fixtures follow SaleBusinessDayTest.
- Still open: migrate and db:table stock_audits on MySQL.

### 2026-11-30 — Stock Audit Step 2b: StockAuditDue — focused tests (13 of 14 passed; fixture fix applied)
- `php artisan test tests/Feature/Stock/StockAuditDueTest.php` (user-run): 13 passed / 1 failed / 41 assertions. Verified: interval day 13 vs 14, clock start date, pass restarts the interval, half-life 49% vs 50%, additions raise the base, never-audited base, sales before the audit ignored, consignment_out not a sale, fail due after 3 days, empty item not due, restocked item due, Lagos day boundary, for-item null.
- Failure: other-store isolation test. Its fixture sold 100 units with no addition movement, so the half-life base was 0. Test defect, not application: fixed by adding an opening_stock movement. StockAuditDue unchanged. Re-run result pending.
- Known limitation: stock with no ledger additions cannot trigger half-life (interval still applies); accepted, not changed.
- Still open: migrate and db:table stock_audits on MySQL.

### 2026-11-30 — Stock Audit Step 2: StockAuditDue — VERIFIED (test level)
- `php artisan test tests/Feature/Stock/StockAuditDueTest.php` (user-run): 14 passed / 41 assertions after the fixture fixes (helper renamed dueStatus(); other-store test given an opening_stock addition). StockAuditDue was not changed during the fixes.
- Not covered: stock with no ledger additions cannot trigger half-life (interval still applies); accepted limitation.
- Step 3 (stock.audit permission and StockAuditPolicy) starting; design: admin and finance hold it, store staff cannot audit their own store, no exemption for super-admin.
- Still open: migrate and db:table stock_audits on MySQL; sale-form hint files staged but uncommitted.

### 2026-11-30 — Stock Audit Step 3: Permission and Policy — VERIFIED (test level)
- `php artisan test tests/Feature/Stock/StockAuditPolicyTest.php tests/Feature/RbacTest.php` (user-run): 23 passed / 162 assertions. git diff confirmed: stock.audit definition, admin and finance grants, RbacTest entry.
- Verified: auditors view and record; store staff view only; an auditor who works in the store cannot audit it; ended assignment does not block; inactive user and inactive store denied; seeded roles admin, finance, super-admin.
- Not done: RbacSeeder on dev, migrate and db:table stock_audits on MySQL (pending output). The first `git diff --check` output was lost to a pager.
- Step 4 (RecordStockAudit) design: transactional; expected = locked stock_levels.quantity; pass if shortage <= 3, fail above; surplus passes and is flagged; fail needs a 10-1000 character note; refused when not due; due_reason priority after_failure, half_life, interval; never changes stock or the ledger.

### 2026-11-30 — Stock Audit Step 4: RecordStockAudit — VERIFIED (test level)
- `php artisan test tests/Feature/Stock/RecordStockAuditTest.php` (user-run): 19 passed / 47 assertions. git diff --check clean.
- Verified: exactly 3 short passes, 3.001 short fails; surplus passes and is flagged; failed audit needs a note of at least 10 characters; not-due and no-level items refused; after-failure re-audit after 3 days; half-life reason recorded; store staff, users without the permission, inactive users and inactive stores refused; invalid counts refused; stock and ledger unchanged; Lagos business date.
- Not covered: real concurrent audits (level lock and not-due check are the safeguard).
- Step 5 design: /stores/{store}/audits (queue, history, summary), blind-count record dialog with spinner, POST stores.audits.store, store-page link. Decision pending: blind count (expected figure hidden from the auditor), recommended.
- Commit of Steps 1-4 supplied (staged by name); hash to be recorded.

### 2026-11-30 — Stock Audit Step 5: Blind Count APPROVED
- Decision (user): audits are blind. The record dialog shows the item and unit only; the expected quantity is never rendered in the queue, the dialog or any data attribute. It is visible only in the history after an audit is recorded.
- Step 5 awaits inspection output (routes, StoreDebtController, debts view and JS, store show page links).

### 2026-11-30 — Stock Audit Step 5: Audit Page and Blind Count — IMPLEMENTED (not yet verified)
- Added StockAuditController (index, store), routes stores.audits.index (GET /stores/{store}/audits) and stores.audits.store (POST /stores/{store}/audits/{stockItem}), stores/audits/index.blade.php (summary cards, due-first queue, history with expected/counted/difference, one shared record dialog with spinner and reopen-on-error), resources/js/stores/audits.js (imported in app.js), an Audits link on the store page, StockAuditPageTest (13).
- Blind count (user decision): StockAuditDue balance and base quantity are dropped in the controller; the queue and dialog never receive an expected figure; it appears only in history after an audit. A test asserts a distinctive balance (73.25) is absent from the page HTML.
- Edits to routes/web.php, app.js and stores/show.blade.php via anchor-checked scripts; backups in /tmp/*.audit5.bak. Whether the Audits link sits inside another feature's @can on the store page is unchecked.
- Not built: sidebar link, queue pagination, Step 6 stock dashboard and charts.
- Results pending (tests, view:cache, build).

### ### 2026-11-30 — Stock Audit Step 5: Audit Page and Blind Count — VERIFIED (test level)
- `php artisan test tests/Feature/Stock/StockAuditPageTest.php` (user-run): 13 passed / 38 assertions. view:cache and npm run build clean.
- Migration 2026_11_30_100000 Ran (batch 66) on dev MySQL; db:table output not seen.
- Verified: blind count (expected quantity absent before an audit, present in history after); staff view-only; outsider 403 and guest redirect; due items first; other store's items hidden; pass and fail recording; fail without note refused; not-due item refused; staff cannot audit own store.
- git diff --check: trailing whitespace at StoreCreditAdminController.php:72 and log lines 7186/7270 (empty "### " headings).
- Audit files uncommitted (git status ??). Sale-form hint files staged, tests unreported. Mixed working tree (~25 unrelated modified files).
- Not verified: browser check of blind count/dialog/spinner/Audits link; RbacSeeder run for stock.audit on dev; full suite; push (credential).
- Next: Stock/RbacTest run, audit commit, browser check, Step 6 design.

### ### 2026-11-30 — Stock Audit: Remaining Scope Split (DESIGN PRESENTED)
- Step 5 results recorded as verified (13 passed / 38 assertions; migration batch 66).
- Remaining: 6A queue/history pagination; 6B sidebar link + cross-store overview (stock.audit holders) + staff redirect; 6C stock dashboard (5 charts, per-unit).
- Risk flagged: availability/value charts could undermine the blind count for auditors; recommendation is to hide them from auditors, and hide cost from assistants. Awaiting approval. No code changed.

### 2026-11-30 — Stock Audit 6A: Queue/History Pagination — SCRIPT SUPPLIED (not yet run or verified)
- scripts/stock_audit_6a.py: anchor-checked edits to StockAuditController::index (queue 15/page via queue_page, history 10/page, both clamped, query string kept; summary and dialog reopen use the full queue) and stores/audits/index.blade.php (queue loop over $queuePage, queue links). Backups /tmp/*.6a.bak.
- Pending: run output, StockAuditPageTest rerun, StockAuditPaginationTest (needs StockAuditPageTest fixtures), browser check.
- Dashboard Stock Audits link planned after the 6B overview exists.

### 2026-11-30 — Stock Audit 6A: StockAuditPaginationTest — WRITTEN (results pending)
- Added tests/Feature/Stock/StockAuditPaginationTest.php (6 tests): queue page 2, whole-queue summary, clamping (queue_page and history), history 10/page, query string kept, blind count on every queue page. Fixtures duplicated from StockAuditPageTest.
- Dashboard card and sidebar link deferred to 6B (needs the /stock-audits overview route, which does not exist yet).

### 2026-11-30 — Stock Audit 6B part 2: Links — IMPLEMENTED (not yet verified)
- scripts/stock_audit_6b2.py: sidebar "Stock Audits" (Operations, viewOverview), "Audits" under My Account for store staff, dashboard card before My store, route my-store.audits + StockAuditController::mine. Backups /tmp/*.6b2.bak.
- StockAuditLinksTest (4): admin, super-admin and finance see the link; sales does not; staff redirect; no-store 404.
- Pending: test/route output; RbacSeeder on dev for stock.audit unconfirmed; browser check.

### 2026-11-30 — Stock Audit 6A/6B/6C1: Wider Run VERIFIED; Staff Permissions Scope Investigated
- `php artisan test tests/Feature/Stock tests/Feature/RbacTest.php` (user-run): 250 passed / 1117 assertions / 0 failed.
- Audit work still uncommitted (mixed staged/unstaged). STORE_AUDIT_INTERVAL_DAYS=3 still in .env.
- Staff create form lists all 8 roles, roles only; hasPermission() is role-derived only; 87 permissions exist. No per-user permission layer. StoreStaffRequest is in app/Http/Requests/Staff/.
- Options: A new roles; B per-user permission checkboxes (architecture change). Awaiting decision plus permission/role listings. No code changed.

### 2026-11-30 — Staff Permissions Design A: Seeder Inspected
- RbacSeeder re-run on dev (user-run): 8 roles, 87 permissions, super-admin 84 (3 unexplained; probably stale permission rows not in the seeder; to be confirmed by listing).
- Earlier "86 permissions" note was a miscount. Role definition format confirmed (name, slug, description, permissions[]).
- Pending: seeder tail/anchors, RbacTest role-list lines, the 3-permission diff, confirmation of the five roles and a store-staff role. No code changed. STORE_AUDIT_INTERVAL_DAYS=3 still in .env; audit work uncommitted.

### 2026-11-30 — Stock Audit Item Panel Wiring — COMMITTED
- Commit 3212e49: StockItem::audits(), StockItemController::show audit panel data, stock/show.blade.php include. Panel (audit-panel.blade.php) was committed earlier in e695bbd.
- Branch 25 commits ahead of origin; not pushed (credential issue).
- Uncommitted: restyle files, deploy-server.sh, StoreCreditAdminController.php (trailing whitespace line 72). .env STORE_AUDIT_INTERVAL_DAYS=3 to reset to 14.
- Open: push, browser checks, loans-discontinued design.

### 2026-11-30 — Admin Read Access to Store Sales — VERIFIED (test level)
- Duplicate @endif removed from stores/sales/partials/results.blade.php; manager test rewritten. StoreSalesHttpTest + SalesDashboardLagosDayTest: 11 passed / 32 assertions (user-run).
- Stock page: user reports figures do not match what the store holds, including consigned stock. Suspects: owner store shown instead of holding store; unfiltered levels->first() without store_id. Diagnosis pending. No code changed.

### 2026-11-30 — Admin Stock List: Wrong Store Figures — FIX PROPOSED (not verified)
- StockItemController::index for admins without store_id used levels->first() (arbitrary store). Fix: redirect to a default store (warehouse first). Store 1 data checked: consigned item #2 qty 40 present as expected.
- Tests pending.

### 2026-11-30 — Admin Stock List Default Store — APPLIED (test level: no regression)
- StockItemController::index redirects admins without store_id to a default store (warehouse first). php -l clean; StockItemHttpTest 14 passed / 89 assertions (user-run).
- Not verified: admin two-store scenario (no test yet); browser check pending.

### 2026-11-30 — Stock/Sales Charts — STEP 1 STARTED (not verified)
- Stock page admin filter: removed dead "All stores" option, relabelled "Store".
- Added StockDashboardData (available per unit, 30-day movement mix). php -l pending. No tests yet.
- Pending: panel markup, doughnut/stacked charts, sales chart data, AJAX redraw.

### 2026-11-30 — Item Page Stock Charts — WIRED (not verified)
- Added StockItemChartData (movement mix by quantity, sold per Lagos day, available vs quarantined) and a collapsible panel on stock/show for all viewers; item page already exposes the ledger, so no new disclosure. Balance-over-time chart held pending direction mapping. No tests yet.

### 2026-11-30 — Sales Charts — WIRED (not verified)
- Added SalesChartData (revenue vs collections per Lagos day, payment methods, weekday, top items, outstanding age) with 7/28/90-day selector; panel on stores/sales/index. php -l and tests pending; no chart tests yet.

### 2026-11-30 — Sales Charts — Page Renders; Admin Stock/Sales Read Access
- SalesChartData aging query changed from HAVING to whereRaw. StoreSalesHttpTest (user-run): 10 passed / 30 assertions.
- Admin/super-admin read access to store sales verified at test level (earlier: 11 passed / 32). Stock list defaults admins to a store; stock list panel and item-page charts reported visible by user.
- Not verified: sales chart values in browser, chart-data tests (none written), full suite. Uncommitted.

### 2026-12-01 — TROUBLESHOOT: Edit stock / Add quantity buttons missing for store staff
- Symptom: stock item page hides "Edit stock details" and "Add quantity" for store coordinator and assistant.
- Cause: not yet confirmed; view gate is $canManageItems && item.store_id === level.store_id.
- Decision requested: both buttons for coordinator AND assistant at their assigned store (origin-store only). Conflicts with the 2026-11-18 rule that assistants cannot edit master records; awaiting confirmation.
- Status: DIAGNOSIS. No code changed.

### 2026-12-02 — Stock Item Page: Add Quantity for Assistants; Admin-Coordinator Flags — VERIFIED (test level)
- Decision (user, option 3): coordinator and assistant may add quantity to origin-store stock; "Edit stock details" stays coordinator-only. Supersedes the 2026-11-18 assistant rule for quantity additions only. Consigned stock stays excluded (origin store must equal the holding store).
- Changed: StockItemController::show() now returns canEditItem and canAddQuantity (assignment-based, so an admin who is also an assigned coordinator gets the buttons for their own store; pure admins stay read-only); storeQuantityAddition and AddStockQuantity accept coordinator or assistant; stock/show.blade.php gates the Edit link, the Add quantity button and the dialog separately. edit/update unchanged (coordinator-only).
- Cause of the missing buttons: show() excluded anyone holding stores.manage (inferred; not confirmed against the affected users' permissions).
- Tests: StockItemHttpTest 14 passed / 90 assertions; three assistant tests added (shown/hidden controls, assistant adds quantity, other-store staff refused). Full suite (two shards): 1596 passed / 0 failed / 6106 assertions.
- Test fix: phpunit.xml now pins SUPER_ADMIN_NAME/EMAIL/PASSWORD; SuperAdminSeederTest had been reading the changed .env (email oneyard_admin@oneyardoutfitters.com).
- Not verified: browser check as coordinator, assistant and admin-coordinator; no dedicated admin-coordinator test; consigned stock and ended assignment not tested. SUPER_ADMIN_PASSWORD in .env is still the placeholder; change it before go-live.
- Deploy: StockItemController.php, AddStockQuantity.php, stock/show.blade.php; run optimize:clear and reload PHP-FPM.

### 2026-12-03 — Arbitrage Partnership System: DESIGN PRESENTED (awaiting approval)
- Requested: partners invest principal; weekly pool of 5% of total store net profit (losses subtract; loss week pays nothing) shared pro rata by principal at cycle start; earnings go to the wallet (withdraw or reinvest). Company keeps about 90% (store pool is capped and factor-scaled, so it is 90% or more). Only principal is guaranteed. No cap or performance factor.
- Rules from user: cycle is 6 working days like the store pool; a deposit counts from the first cycle after confirmation; reinvestment becomes principal at the next week boundary; finance confirms deposits and finalizes the pool; admin and super-admin cannot do both on the same record; a partner never approves anything on their own account; unallocated remainder goes to a company reserve entry.
- Proposed: arbitrage_partners, arbitrage_deposits, arbitrage_principal_entries, arbitrage_cycles, arbitrage_cycle_store_profits, arbitrage_pools, arbitrage_pool_shares, arbitrage_company_entries; staff_wallet_entries.arbitrage_pool_share_id; wallet types partner_profit and principal_reinvest; role arbitrage-partner; permissions arbitrage.partner, deposits.confirm, pools.finalize, partners.manage, view_all.
- Open: cycle-day definition, partner-only account confinement, separation-of-duties wording, reinvestment cancel/minimum, principal withdrawal, staff-who-are-partners. Legal review flagged (investment-scheme and principal-guarantee risk).
- Status: DESIGN ONLY. No code changed.

### 2026-12-03 — Arbitrage Partnership: DESIGN APPROVED (user, with defaults)
- Cycle: 6 business days; a business day is a Lagos date on which at least one store opened and closed its daily cash record. Unclosed days hold the cycle. Profit is summed across all stores' closed days in the window.
- Accepted: partner-only accounts confined to partner area and wallet (staff may also hold the permission); nobody confirms a deposit they recorded or finalizes a pool they hold a share in; partner approves nothing on own account; reinvestment debits the wallet at once, minimum NGN 1,000, capped at partner-earned earnings, no cancel, becomes principal at next cycle start; principal withdrawal deferred; staff-who-are-partners allowed.
- Frozen from earlier: pool = 5% of total net profit if the total is above 0 (stores with a loss reduce the total); no cap, no performance factor; pro rata by principal at cycle start; deposit counts from the first cycle after confirmation; floor to the cent per partner, remainder to the company reserve entry; finance confirms deposits and finalizes pools.
- Legal review of the investment-scheme and principal-guarantee risk remains open and is not a build blocker.
- Status: IMPLEMENTATION NOT STARTED. Next: Step 1 inspection (files requested).

### 2026-12-03 — Arbitrage Partnership Step 1: Inspection — DONE; Step 2 (schema, models, config) — SCRIPT SUPPLIED (not yet run or verified)
- Inspected FinalizeStorePool, StorePoolCalculator, StorePoolCycleBuilder, StorePoolPolicy, RequestStaffWithdrawal, StaffWalletEntry, StorePool, config/stores.php, StoreDashboardMetrics methods, RbacSeeder slugs. bcmath present. Last migration batch 66 (stock_audits).
- Findings: StoreDashboardMetrics::performance() takes store and date range; the net-profit formula is private in StorePoolCalculator (left untouched; Step 5 adds a StoreNetProfit helper with a parity test). Store cycles are the next N closed days, written only at finalization; arbitrage follows this. Because cycle starts are not calendar-fixed, principal entries carry effective_after (Lagos date); a cycle counts an entry only if effective_after is before the cycle's first business date.
- Step 2 adds: migration 2026_12_03_100000 (arbitrage_partners, deposits, principal_entries, cycles, cycle_days [unique business_date], cycle_store_profits, pools, pool_shares, company_entries, staff_wallet_entries.arbitrage_pool_share_id unique), 8 models (ledgers append-only), config/arbitrage.php, wallet types partner_profit and principal_reinvest, ArbitrageSchemaTest (13).
- Pending: script run, migrate, test results. Seeder, role, policy and RbacTest are Step 3. Nothing committed; the working tree is mixed with unrelated changes.

### 2026-12-03 — Arbitrage Partnership Step 2: Schema, Models, Config — VERIFIED (test level)
- Migration 2026_12_03_100000 ran on MySQL (1m 21s); db:table confirmed arbitrage_principal_entries (unique deposit and wallet keys, restrict FKs, user/effective_after index). Lint clean; git diff --check clean on StaffWalletEntry.
- `php artisan test tests/Feature/Arbitrage tests/Feature/Earnings` (user-run): 223 passed / 899 assertions. ArbitrageSchemaTest 13 passed.
- Not covered: the cycle_store_profits unique key (needs store fixtures); concurrency.
- Uncommitted at the time of this entry; commit staged by name.

### 2026-12-03 — Arbitrage Step 3: Permissions, Role, Policies — SCRIPT SUPPLIED (not yet run or verified)
- User request: an arbitrage role must be selectable when creating a staff account. Permissions reach people only through roles (no per-user permission layer), so a seeded role is the mechanism; staff-form role list still to be confirmed from StoreStaffRequest and the staff views.
- Adds permissions arbitrage.partner, arbitrage.deposits.confirm, arbitrage.pools.finalize, arbitrage.partners.manage, arbitrage.view (renamed from view_all); role arbitrage-partner (arbitrage.partner only); finance gets confirm, finalize, view; admin gets manage, view; super-admin automatic. RbacTest list updated.
- Policies: ArbitragePartnerPolicy, ArbitrageDepositPolicy, ArbitragePoolPolicy. Rules: no self-management of partner profile; nobody reviews a deposit they submitted or own; review only while pending; finalizer-holds-a-share check deferred to the finalize action (Step 6).
- Step 4 plan: auto-create the partner profile when the role is assigned in the staff form; block removing the role while principal is above zero.
- Pending: script run, RbacTest and ArbitragePolicyTest results, staff-form inspection. Deployment: run RbacSeeder on every environment.

### 2026-12-03 — Arbitrage Step 3: Permissions, Role, Policies — VERIFIED except RbacTest expectation (fixed, pending run)
- `php artisan db:seed --class=RbacSeeder` ran; tinker (user-run): arbitrage-partner holds arbitrage.partner only; finance holds arbitrage.deposits.confirm, arbitrage.pools.finalize, arbitrage.view. Lint clean; git diff --check clean.
- `php artisan test tests/Feature/RbacTest.php tests/Feature/Arbitrage` (user-run): 36 passed / 1 failed / 231 assertions. ArbitragePolicyTest 9 passed, ArbitrageSchemaTest 13 passed. The failure was the stale role expectation (11 vs 12 roles); fixed in the test only by adding arbitrage-partner and updating the count. Re-run result pending.
- Staff form: StoreStaffRequest validates roles only by existence; create and edit views list every role from StaffController. The new role should appear with no code change, unless the controller filters (not yet read).
- Step 4 proposal (awaiting agreement): assigning the role creates or reactivates the partner profile; removal is blocked while principal, a pending deposit or reinvestable earnings exist, otherwise the profile is closed; nobody changes this role on their own account.
- Deployment: run RbacSeeder on every environment.

### 2026-12-03 — Arbitrage Step 3: Permissions, Role, Policies — VERIFIED and COMMITTED
- `php artisan test tests/Feature/RbacTest.php tests/Feature/Arbitrage` (user-run): 37 passed / 243 assertions (RbacTest role expectation corrected to 12 roles). Commit 05f4e69.
- Staff forms: StaffController lists every role from the roles table on create and edit, so Arbitrage Partner is selectable with no view change.

### 2026-12-03 — Arbitrage Step 4a: Role-to-Profile Sync — SCRIPT SUPPLIED (not yet run or verified)
- Adds SyncArbitragePartnerRole, called from StaffController store() and update(). Gaining the role creates or reopens the partner profile (created_by = actor); losing it closes the profile (row kept) only when no principal (any effective date) and no pending deposit remain. Nobody changes the role on their own account. Changing it needs arbitrage.partners.manage; other role changes are a plain sync.
- Simplifications versus the earlier proposal: no earnings blocker (the wallet stays open to any active account); principal payout is deferred, so removal stays blocked for anyone with principal.
- Tests: ArbitragePartnerRoleSyncTest (11), including one through route staff.store. Results pending.
- Open: suspension is not set anywhere yet; removal closes a suspended profile and re-assignment reopens it.
- Next: Step 4b, partner deposits (declare, confirm, reject, effective_after).

### 2026-12-03 — Arbitrage Step 4a: Role-to-Profile Sync — VERIFIED (test level)
- `php artisan test tests/Feature/Arbitrage tests/Feature/Staff tests/Feature/RbacTest.php` (user-run): 90 passed / 394 assertions. ArbitragePartnerRoleSyncTest 11 passed, including creation of a staff account with the role through route staff.store.
- Step 2 committed as ed1df3e; Step 3 as 05f4e69 (committed before Step 2, so that commit alone is not self-contained). Step 4a uncommitted at the time of this entry.
- Not covered: editing roles through the browser (update() uses the same action); suspension is not set anywhere yet.

### 2026-12-03 — Arbitrage Step 4b: Deposits — DESIGN PRESENTED (awaiting three answers and file output)
- Planned: AcceptArbitrageTerms, SubmitArbitrageDeposit (partner or manager mode; manager stays submitted_by so cannot confirm), ConfirmArbitrageDeposit (locked; effective_after = Lagos confirmation date; one principal entry per deposit), RejectArbitrageDeposit (reason 10-500). Terms must be accepted at the current version before declaring. Proof on the private disk under a UUID name.
- Defaults pending: minimum deposit 10,000, bank-transfer proof required, 3 pending per partner.
- Needed first: RecordStoreDebtPayment, StoreDebtController receipt code, StoreBusinessDay, filesystem disks (not yet read). No code changed.

### 2026-12-03 — Arbitrage Step 4a: Role-to-Profile Sync — COMMITTED
- Commit 2fb9cb4 (SyncArbitragePartnerRole, StaffController two-line change, ArbitragePartnerRoleSyncTest). Verified earlier: 90 passed / 394 assertions across Arbitrage, Staff and RbacTest.

### 2026-12-03 — Arbitrage Step 4b: Deposits — SCRIPT SUPPLIED (not yet run or verified)
- Defaults applied (user gave no answers): minimum deposit NGN 10,000; bank-transfer proof and reference required, cash needs neither; at most 3 pending deposits per partner. Config: deposit_minimum, deposit_max_pending.
- Adds AcceptArbitrageTerms, SubmitArbitrageDeposit (partner or manager mode; terms at current version and active profile required; proof on private local disk under a UUID name, deleted on failure), ConfirmArbitrageDeposit (locked; policy re-checked on the locked row; partner profile must be active; effective_after = Lagos date of confirmation via StoreBusinessDay; one principal entry per deposit), RejectArbitrageDeposit (reason 10-500; proof kept). ArbitrageDepositTest (about 26 tests).
- Not built: routes, controllers, screens, proof download route, notification emails (Step 8).
- Pending: script run, lint, test results. Next: Step 5, cycle builder and profit aggregator (files requested).

### 2026-12-03 — Arbitrage Step 4b: Deposits — VERIFIED (test level) and COMMITTED
- `php artisan test tests/Feature/Arbitrage` (user-run): 55 passed / 172 assertions (ArbitrageDepositTest 22). Commit b714d56. Not covered: routes, screens, proof download, notifications (Step 8).

### 2026-12-03 — Arbitrage Step 5: Cycle Builder, Store Net Profit, Profit Aggregator — SCRIPT SUPPLIED (not yet run or verified)
- Schema read (user-run): store_daily_cash_records unique on (store_id, business_date); closed means closed_by, closing_cash and closing_bank set. Sales, payments and expenses need an open daily record, so a store's activity in a window lies within its from-to date range.
- Adds app/Support/Arbitrage/ArbitrageCycleBuilder (next N distinct business dates on or after ARBITRAGE_CUTOVER_DATE not already in a saved cycle; dates need not be consecutive; an open store record on or before the last date holds the cycle), StoreNetProfit (store-pool formula: gross margin x min(1, collections / revenue) minus operating expenses; pure fromPerformance plus forRange via StoreDashboardMetrics), ArbitrageProfitAggregator (per store with closed days; total sums all stores, losses subtract; pool = rate x total when above zero else 0.00; half-up cents; optional resolver closure for tests). All read-only.
- Tests: ArbitrageCycleBuilderTest (11), ArbitrageProfitAggregatorTest (11), StoreNetProfitTest (5). Results pending.
- Not covered: forRange against real sales fixtures; parity with StorePoolCalculator (fixtures requested).
- Inherited limitation: credit sales collected after the window never add profit to a later window. Open default: only unclosed days hold a cycle (no per-store stock-variance or remittance holds).

### 2026-12-03 — Arbitrage Step 6: Allocation and Finalization — 104 of 106 passed; 2 test-helper defects fixed (pending re-run)
- `php artisan test tests/Feature/Arbitrage` (user-run): 104 passed / 2 failed / 340 assertions. All 13 FinalizeArbitragePoolTest tests passed (shares, remainder to company, loss week, hold, no self-finalize, inactive credited, authorization). The 2 failures were in ArbitrageAllocatorTest: share() was declared to return an array but returns null for an absent partner; return type changed to ?array in the test only.
- Uncommitted at this entry.

### 2026-12-03 — Arbitrage Step 7: Reinvestment — SCRIPT SUPPLIED (not yet run or verified)
- Adds ReinvestArbitrageEarnings: partner area policy, current terms, active profile, minimum NGN 1,000 (config reinvest_minimum), cap = min(partner-earned earnings [partner_profit minus earlier reinvests], available balance [existing StaffWithdrawal::availableCents, open withdrawals subtracted]); one transaction under the same user lock the withdrawal request takes; debits the wallet with a principal_reinvest entry and writes a principal entry with effective_after = Lagos today linked by wallet_entry_id. Not cancellable.
- Tests: ReinvestArbitrageEarningsTest (11). Also adds StoreNetProfitParityTest (3): the store-pool calculator and the arbitrage net-profit formula must agree on revenue, collections, ratio, margin, expenses and net profit. Expenses are zero in all three cases (StoreExpense fixture columns unknown).
- Next: Step 8, HTTP and screens (partner area, finance deposit queue, cycle preview and finalize, history, notifications). Layout files requested.

### 2026-12-03 — Arbitrage Steps 6 and 7: Allocation, Finalization, Reinvestment — VERIFIED (test level)
- `php artisan test tests/Feature/Arbitrage` (user-run): 119 passed / 402 assertions. ArbitrageAllocatorTest 11, FinalizeArbitragePoolTest 13, ReinvestArbitrageEarningsTest 10, StoreNetProfitParityTest 3 (store pool and arbitrage net profit agree on revenue, collections, ratio, margin, expenses and net profit; expenses are zero in the fixtures). Committed in two commits after this entry (commands supplied).
- Not covered: real concurrency (locks and unique keys only); expense fixtures in the parity test.

### 2026-12-03 — Arbitrage Step 8a: Partner Area and Deposit Queue — SCRIPT SUPPLIED (not yet run or verified)
- Adds ArbitragePartnerController (page, accept terms, declare deposit, reinvest), ArbitrageDepositController (queue with status tabs, confirm, reject with reason, private proof download via Gate view), views arbitrage.partner.show and arbitrage.deposits.index, route group arbitrage.* appended to routes/web.php, sidebar entries (Arbitrage under My Account for partners via the area policy; Arbitrage Deposits under Finance & Earnings via viewAny). No new JavaScript: the existing data-submit-spinner hook and details elements are used. ArbitrageHttpTest (14 tests). Results pending.
- Not built: cycle preview, finalize screen, history, partner list, manager record-on-behalf form (8b); notification emails (8c). Browser verification pending.

### 2026-12-03 — Arbitrage Step 8a: Partner Area and Deposit Queue — VERIFIED (test level, one test fixed)
- `php artisan test tests/Feature/Arbitrage` (user-run): 132 passed / 1 failed / 459 assertions. Routes registered (8), view cache clean, nav diff as intended. The one failure was a test defect: the page text "required for bank transfers" also contains "bank transfer", so substr_count was 2. Fixed in the test (distinct amount for the other partner's deposit; assert it is not shown).
- Uncommitted at this entry. Browser verification pending. The 8a forms put data-loading-text on the form; the store pool pattern puts it on the submit button, so the spinner label may not show (check in browser).

### 2026-12-03 — Arbitrage Steps 6 and 7: Allocation, Finalization, Reinvestment — VERIFIED (test level)
- `php artisan test tests/Feature/Arbitrage` (user-run): 119 passed / 402 assertions. ArbitrageAllocatorTest 11, FinalizeArbitragePoolTest 13, ReinvestArbitrageEarningsTest 10, StoreNetProfitParityTest 3 (store pool and arbitrage net profit agree on revenue, collections, ratio, margin, expenses and net profit; expenses are zero in the fixtures). Committed in two commits after this entry (commands supplied).
- Not covered: real concurrency (locks and unique keys only); expense fixtures in the parity test.

### 2026-12-03 — Arbitrage Step 8a: Partner Area and Deposit Queue — SCRIPT SUPPLIED (not yet run or verified)
- Adds ArbitragePartnerController (page, accept terms, declare deposit, reinvest), ArbitrageDepositController (queue with status tabs, confirm, reject with reason, private proof download via Gate view), views arbitrage.partner.show and arbitrage.deposits.index, route group arbitrage.* appended to routes/web.php, sidebar entries (Arbitrage under My Account for partners via the area policy; Arbitrage Deposits under Finance & Earnings via viewAny). No new JavaScript: the existing data-submit-spinner hook and details elements are used. ArbitrageHttpTest (14 tests). Results pending.
- Not built: cycle preview, finalize screen, history, partner list, manager record-on-behalf form (8b); notification emails (8c). Browser verification pending.

### 2026-12-03 — Arbitrage Step 8b: Finance Screens — SCRIPT SUPPLIED (not yet run or verified)
- Adds ArbitragePoolController (cycle preview from ArbitrageCycleBuilder, ArbitrageProfitAggregator and ArbitrageAllocator; principal owed; company reserve balance; unclosed store days; holds; last 10 finalized cycles; finalize via FinalizeArbitragePool, a hold or incomplete cycle surfaces as a validation error and writes nothing) and ArbitragePartnerAdminController (partner list with status, terms, principal, deposits waiting; admin-only record-a-deposit-on-behalf form using SubmitArbitrageDeposit with the admin as submitted_by). Finalize button only for users with arbitrage.pools.finalize, only when ready and not on hold; a finance user holding principal in the cycle sees an explanation. Routes arbitrage.pools.* and arbitrage.partners.*; sidebar entries Arbitrage Pools and Arbitrage Partners. No new JavaScript (existing data-open-dialog / data-close-dialog handlers).
- Tests: ArbitragePoolHttpTest (about 15). Results pending.
- Not built: partner suspend or reopen action; notifications (8c). Browser verification pending. Steps 6 and 7 still uncommitted.

### 2026-12-03 — Arbitrage Step 8b: Finance Screens — VERIFIED (test level)
- `php artisan test tests/Feature/Arbitrage` (user-run): 147 passed / 520 assertions. Two failures fixed: storeDeposit() now calls Gate::authorize('submitFor', ...) so own-account and finance attempts return 403; the partner list column header renamed "Actions" so finance no longer sees "Record a deposit".
- Not verified: browser walkthrough; uncommitted.

### 2026-12-03 — Arbitrage Step 8c: Notification Emails — VERIFIED (test level)
- Queued SendArbitrageMail (RateLimited('mail'), backoff, no encryption); mailables ArbitrageDepositDeclared, ArbitrageDepositReviewed, ArbitragePoolShareCredited with branded views on the withdrawal request-received layout; ArbitrageNotifier; DB::afterCommit hooks in Submit, Confirm, Reject and Finalize actions.
- Recipients: declared -> partner (only when someone else recorded it) plus active holders of arbitrage.partners.manage or arbitrage.deposits.confirm, never the recorder; reviewed -> partner; pool -> active partners with a share above zero.
- Defects fixed during testing: notifier and mailables used ->user but ArbitrageDeposit's relation is partner() (the catch swallowed the error; it now logs at error level with the message); deposit-reviewed.blade.php had a Blade syntax error caught only at render (directives now on their own lines).
- `php artisan test tests/Feature/Arbitrage/ArbitrageNotificationTest.php` (user-run): 8 passed / 21 assertions. Full Arbitrage folder: pending run (expect 155).
- Not verified: Mailtrap or queue-worker delivery (mind the 550 rate limit), queue-failure isolation, email appearance in a client. Steps 6, 7, 8a, 8b and 8c uncommitted.

### 2026-12-04 — Arbitrage Paystack Deposits — IMPLEMENTED; backend VERIFIED (test level)
- Decision (user): Paystack deposits auto-confirm with no finance step. Principal equals the verified amount paid; effective_after is the Lagos date of verification.
- Added migration 2026_12_04_100000 (access_code, authorization_url, gateway_transaction_id, paid_at, gateway_message on arbitrage_deposits), statuses awaiting_payment and failed, method paystack, InitializeArbitragePaystackDeposit, ConfirmPaystackArbitrageDeposit (verifies with Paystack: status, reference, NGN, amount in kobo; system confirmation with reviewed_by and created_by null; idempotent; inactive partner goes to pending for finance; mismatch marked failed), ArbitragePaystackController (start, public callback, signature-checked webhook), routes arbitrage.partner.paystack, arbitrage.paystack.callback and paystack.webhook, and a CSRF exemption for webhooks/paystack.
- `php artisan test tests/Feature/Arbitrage` (user-run): 170 passed / 1 failed before a test fix; ArbitragePaystackDepositTest 16 passed / 48 assertions afterwards.
- Not built: partner-page Paystack form and status labels; finance-queue filtering of awaiting_payment; resume/cancel for abandoned payments.
- Not verified: browser flow with Paystack test keys; webhook registration in the Paystack dashboard.
- Blockers before live keys: legal review of the investment scheme; terms still draft-1.
- Earlier finding: the missing deposit button was terms=NULL for partner 10; the partner must accept the terms once.

### 2026-12-04 — Arbitrage Paystack Deposits: Partner Card and Finance Queue — VERIFIED (test level)
- Partner page: "Pay with Paystack (instant)" card (hidden until terms accepted), readable labels (Awaiting payment, Payment failed), gateway message shown on failed rows. Finance queue: "all" excludes awaiting_payment; failed and system-confirmed (reviewed_by null) rows remain visible; ?status=failed accepted.
- `php artisan test tests/Feature/Arbitrage` (user-run): 175 passed / 605 assertions (ArbitragePaystackUiTest 4).
- Not built: failed tab button, badge colours for new statuses, resume/cancel/expiry of abandoned payments.
- Not verified: browser flow with Paystack test keys; webhook registered in Paystack dashboard.
- Blockers before live keys: legal review; terms still draft-1.

### 2026-12-04 — Arbitrage Rules Change (15% of actual profit, debts, stock cover, return cap, wallet and transparency) — DESIGN PRESENTED (awaiting approval)
- Requested: pool rate 5% to 15% of actual profit after debts; unsold stock is not profit but counts as cover; target partner return up to 12-15% a year without harming company growth; partner wallet page shows principal separately from balance; partners see what and how the funds are invested.
- Proposed: pool = 15% x max(0, net profit - overdue unpaid debts), capped at total principal x 15% x elapsed calendar days / 365, excess to a cap_excess company reserve entry; cover check (stock at cost + receivables + counted cash over debts + principal) as a finance-acknowledged warning; frozen position snapshot at finalization; effective-date rules versioning (old cycles untouched); partner wallet shows counted principal, principal starting next cycle and withdrawable balance separately; "Where the funds are" shows aggregates and the partner's proportional share.
- Note: a 12-15% yearly return at a 15% profit share needs yearly net profit of about 80-100% of total partner principal; a read-only arbitrage:simulate command is proposed first.
- Open: seven questions with defaults; legal review of return wording remains open; cover check is a warning because cash after remittance is not tracked.
- Status: DESIGN ONLY. No code changed.

### 2026-12-04 — Arbitrage Rules Change: DESIGN APPROVED (user, all defaults)
- Approved: pool = 15% x max(0, net profit - overdue unpaid debts), capped at total principal x 15% x elapsed calendar days / 365 (excess to a cap_excess company reserve entry); stock value is never profit and only feeds a cover check (stock at cost + receivables + counted cash over debts + principal, threshold 1.25) that is a finance-acknowledged warning; company keeps at least 80% of profit; partners see aggregates only; effective date and rules versioning so old cycles are untouched; partner wallet shows principal separately from withdrawable balance; "Where the funds are" panel from a frozen position snapshot. A 12-15% yearly return at a 15% share needs yearly net profit of about 80-100% of total partner principal.
- Step 7 answer (expected total principal) still outstanding.

### 2026-12-04 — Arbitrage Rules Step 1: Simulation and Rules Calculator — SCRIPT SUPPLIED (not yet run or verified)
- Adds ArbitragePoolRules (pure pool arithmetic, elapsed days, profit needed for a target), ArbitrageDebts::asAt (outstanding and overdue debts at the end of a Lagos day from creation, due and payment dates; cancelled ignored), ArbitrageCycleHistory (every complete block of 6 closed business days), command arbitrage:simulate (--principal required; --from, --rate, --cap, --cycles), and a rules block in config/arbitrage.php (rate 0.15, annual_cap 0.15, cover_threshold 1.25, effective_date). Nothing in the live pool, finalization or wallet reads the new block yet.
- Tests: ArbitragePoolRulesTest (11), ArbitrageDebtsTest (5), ArbitrageSimulateCommandTest (6). Results pending. store_debts column names assumed from the model and actions (created_at, due_date, status, amount; payments paid_at).
- Still uncommitted: Steps 6, 7, 8a, 8b, 8c and the Paystack deposits.
- Next: run the simulation on dev data; Step 2 schema (arbitrage_pools columns, cap_excess entry type).

### 2026-12-04 — Arbitrage Rules Step 1: Simulation and Rules Calculator — VERIFIED (test level)
- `php artisan test tests/Feature/Arbitrage` (user-run): 199 passed / 686 assertions (ArbitragePoolRulesTest 11, ArbitrageDebtsTest 5, ArbitrageSimulateCommandTest 6). store_debts columns confirmed by db:table. Command arbitrage:simulate is registered.
- `php artisan arbitrage:simulate --principal=5000000` (user-run): "No complete cycle of 6 business days yet" because dev data has fewer than 6 closed business days. A preview with ARBITRAGE_CYCLE_DAYS=3 was suggested; result pending. The 12-15% question stays open until real weeks of trading exist.
- Still uncommitted: Steps 6, 7, 8a, 8b, 8c, Paystack deposits, terms page, rules Step 1.

### 2026-12-04 — Arbitrage Rules Step 2: Schema and Model Fields — SCRIPT SUPPLIED (not yet run or verified)
- Migration 2026_12_04_120000 adds nullable columns to arbitrage_pools: rules_version, elapsed_days, overdue_debts, pool_before_cap, return_cap, excess_amount, cover_ratio, cover_ack_by (FK users, restrict), cover_ack_reason. ArbitragePool fillable and casts updated; ArbitrageCompanyEntry gains TYPE_CAP_EXCESS ('cap_excess'). ArbitrageRulesSchemaTest (5). Nothing reads the columns yet; the live pool still uses the 5% rule.
- Pending: script run, migrate, test results. Next: Step 3, the company position snapshot (stock at cost, receivables, counted cash, debts, principal, cover ratio).

### 2026-12-04 — Arbitrage Simulation on Dev Data (1-day cycles)
- arbitrage:simulate --principal=5000000 (user-run) with ARBITRAGE_CYCLE_DAYS=1: 3 cycles replayed. Net profit -1,000.00 / 6,219.12 / 7,140.00; pool payable 0.00 / 932.87 / 1,071.00; total pool 2,003.87 on net 12,359.12; cap never bound; overdue debts 0.00 throughout.
- Reading: 3.66% annualised is a 4-day extrapolation, not a forecast. 12-15% yearly needs NGN 4-5M yearly net profit at 5M principal; dev data (~4,100/day) is far below that. Insufficient data to decide.
- ARBITRAGE_CYCLE_DAYS=1 must be reverted to 6 before any real finalize.

### 2026-12-04 — Arbitrage Rules Step 3: Company Position — DESIGN APPROVED
- User approved defaults: confirmed remittances reduce store cash; pending remittances still count as in store; no age haircut on receivables; cover threshold 1.25 from config.
- Cover ratio = (stock at cost + receivables + counted cash) / (debts + principal). Read-only; no schema change; labelled "as computed at", not historical.
- Awaiting schema output (stock_levels, credit tables, store_remittances, daily cash records, ArbitrageDebts). No code changed.

### 2026-12-04 — Arbitrage Rules Step 3: Inspection
- Schemas read (user-run): stock_levels (inventory_value, quarantine separate), store_credit_offers (repayable_amount), store_credit_repayments, store_remittances (amount_cash, amount_bank, status), store_daily_cash_records (closing_cash, closing_bank, closed_by), ArbitrageDebts::asAt, config rules.cover_threshold 1.25.
- Defaults applied: credit counted at remaining repayable amount (commission shown separately); per-store cash floored at zero; confirmed remittances only.
- Pending: arbitrage_principal_entries, stock_sales and stock_sale_payments schemas, allocator principal query. No code changed.

### 2026-12-04 — Arbitrage Rules Step 3: Inspection Complete
- Schemas read (user-run): arbitrage_principal_entries (signed amount, effective_after), stock_sales (total_amount), stock_sale_payments (amount; tip_amount separate).
- Decision: principal counted as the allocator does (per-user sum, positive nets only, effective_after before the as-at date); sale receivable uses amount not tips; aggregate SQL, no per-sale loop.
- Pending: allocator where-clause and StoreNetProfitParityTest fixtures. No code changed.

### 2026-12-04 — Arbitrage Rules Step 3: Allocator Principal Rule Confirmed
- Allocator (user-run output): ArbitragePrincipalEntry whereDate('effective_after','<',$from); per-user bcadd of amount; non-positive nets dropped. Position will replicate this exactly.
- Pending: parity-test fixture body, stock_items and stock_sale_items schemas. No code changed.

### 2026-12-04 — Arbitrage Rules Step 3: ArbitrageCompanyPosition — IMPLEMENTED (not yet verified)
- Added app/Support/Arbitrage/ArbitrageCompanyPosition.php (read-only): stock = SUM(stock_levels.inventory_value), quarantine excluded; sale receivables = unpaid balances (tips excluded); credit = remaining repayable on dispatched offers with commission shown separately; cash = per store, latest closed day less confirmed remittances dated on/after it, floored at 0; debts via ArbitrageDebts::asAt; principal counted as ArbitrageAllocator does (effective_after before the as-at date, per-user net, positives only). Ratio null when liabilities are zero; threshold from arbitrage.rules.cover_threshold.
- Added ArbitrageCompanyPositionTest (11 tests). Results pending.
- Not done: Step 4 (persist in snapshot, finance-acknowledged cover warning, live rules in finalization), partner "where the funds are" panel (Step 6).
- Reminder: ARBITRAGE_CYCLE_DAYS=1 still active in .env; revert to 6 before any real finalize.

### 2026-12-04 — Arbitrage Rules Step 3: ArbitrageCompanyPosition — VERIFIED (test level)
- `php artisan test tests/Feature/Arbitrage/ArbitrageCompanyPositionTest.php` (user-run): 11 passed / 19 assertions. Full Arbitrage folder: 215 passed / 739 assertions / 0 failed.
- git diff --check: no issues in the new files; pre-existing whitespace at StoreCreditAdminController.php:72 and log lines 7186/7270/7609.
- Not verified: run on real dev data; debt payments inside the position; nothing consumes the position yet (live pool still 5%).
- Reminder: ARBITRAGE_CYCLE_DAYS=1 in .env; revert to 6 before any real finalize.

### 2026-12-04 — Arbitrage Rules Step 4: Finalization on the New Rules — DESIGN PRESENTED (awaiting approval)
- Proposed: rules v2 by effective date on the cycle's last business date (old path untouched); pool = min(15% x max(0, net profit - overdue debts), principal x 15% x elapsed days / 365); persist rules fields on arbitrage_pools; cap_excess company entry; cover shortfall needs a finance acknowledgement reason (stored in cover_ack_by/reason); preview shows the same calculation.
- Risks recorded: cap principal at cycle start; cover is current-state; terms still draft-1 with 5%; effective date must be set deliberately after legal review.
- Awaiting approval and the five file outputs. No code changed.

### 2026-12-04 — Session recovery: log re-read, state reconciled
- Recovered from the pasted log: Rules Step 3 (ArbitrageCompanyPosition) verified at test level (215 passed in the Arbitrage folder); Step 4 (finalization on the new rules) design presented and awaiting approval; live pool still on the old 5% rule; ARBITRAGE_CYCLE_DAYS=1 still in .env; Steps 6, 7, 8a, 8b, 8c, Paystack deposits, terms page and rules Steps 1-3 uncommitted.
- User said "continue from here" and added the wallet requirement below. Step 4 needs ArbitrageCompanyPosition's API (not pasted), so the wallet unit is built first.

### 2026-12-04 — Partner Wallet: Principal Shown Separately; Reinvest From the Wallet — SCRIPT SUPPLIED (not yet run or verified)
- User requirement: the wallet shows the arbitrage principal, distinct from the current balance (earnings); funds move from the wallet into principal when the partner reinvests.
- Adds ArbitragePartnerPosition (read-only: total principal, earning in the current cycle, starting next cycle measured against the in-progress cycle's first business date or today, deposits waiting, earned, reinvested, reinvestable, minimum, profile status, terms, can_reinvest), wallet partial arbitrage-principal shown only to partners (Gate area), included between Balances and Wallet entries; WalletController passes partnerPosition; reinvest form on the wallet posts to arbitrage.partner.reinvest with return_to=wallet, and ArbitragePartnerController::reinvest redirects to the wallet only for that value (otherwise unchanged). Refused reinvestments return to the wallet with the error. No "guaranteed" wording added.
- Tests: WalletPartnerPrincipalTest (11). Results pending. Backups in /tmp/*.wallet1.bak.
- Not done: friendly labels for partner_profit and principal_reinvest in the wallet entries list (view tail not seen); browser check.
- Next: Rules Step 4, finalization on the new rules (needs ArbitrageCompanyPosition API; effective date left unset until the legal review).

### 2026-12-04 — Partner Wallet: Principal Shown Separately; Reinvest From the Wallet — VERIFIED (test level)
- `php artisan test tests/Feature/Arbitrage tests/Feature/Earnings/MyWalletTest.php` (user-run): 235 passed / 813 assertions. WalletPartnerPrincipalTest 13 passed (principal split by when it starts earning, kept apart from the balance, reinvest from the wallet returns to the wallet, refused reinvestment returns with the error, one partner never sees another's principal). Diffs confirmed: WalletController passes partnerPosition; the wallet view includes the principal section; ArbitragePartnerController::reinvest redirects to the wallet only for return_to=wallet.
- Not verified: browser. Uncommitted.

### 2026-12-04 — Wallet Entry Labels — SCRIPT SUPPLIED (not yet run or verified)
- The wallet entries list printed ucfirst(type), so partner_profit would read "Partner_profit". Adds labels (Arbitrage earnings, Reinvested into principal, Store bonus; underscores replaced for others) and colours (partner_profit, store_bonus, commission green; principal_reinvest red). WalletEntryLabelsTest (2). Results pending.

### 2026-12-04 — Arbitrage Rules Step 4: Finalization and Preview on the New Rules — SCRIPT SUPPLIED (not yet run or verified)
- Position API read (ArbitrageCompanyPosition::calculate: stock, sale_receivables, credit_receivables, credit_commission, cash, debts, overdue_debts, principal, assets, liabilities, cover_ratio, threshold, meets_threshold).
- Adds ArbitrageRulesVersion (rules apply to a cycle whose last business date is on or after arbitrage.rules.effective_date; unset means the original 5% rule everywhere) and ArbitrageCyclePlan (shared by preview and finalize: aggregator, then under the new rules the pool from ArbitragePoolRules with overdue debts at the cycle end, elapsed days from the previous finalized cycle's end, principal at cycle start, plus the company position). FinalizeArbitragePool now takes an optional cover acknowledgement reason: a cover shortfall needs 10-500 characters or nothing is written; the pool row stores rules_version, elapsed_days, overdue_debts, pool_before_cap, return_cap, excess_amount, cover_ratio, cover_ack_by and cover_ack_reason (acknowledgement only when cover was short); a cap_excess company entry is written for the excess. Preview gets a "How the pool is worked out" card and the cover warning with a reason box inside the finalize dialog.
- Tests: ArbitrageRulesFinalizeTest (11), ArbitrageRulesPoolPageTest (6). Results pending. Backups /tmp/*.rules4.bak.
- Decisions: effective date left unset (live behaviour unchanged) until the legal review and final terms; cover is today's state.
- Reminders: ARBITRAGE_CYCLE_DAYS=1 in .env must be 6 before any real finalize; terms still draft-1 and describe the old rule.
- Next: Step 5, partner "Where the funds are" panel (aggregates and proportional share, from the frozen snapshot).


### 2026-12-04 — Arbitrage Rules Step 4: 241 of 245 passed; two defects found (pending fix run)
- `php artisan test tests/Feature/Arbitrage` (user-run): 241 passed / 4 failed / 855 assertions. Diffs for FinalizeArbitragePool and ArbitragePoolController confirmed as intended; view:cache clean.
- Cause 1 (application): the finalize closure captured only $actor, so $coverAckReason was undefined when the new rules applied (3 failures: cover shortfall, and two pool-page finalize tests). Fixed by capturing it in the closure. Old-rule finalization was unaffected.
- Cause 2 (test): the preview card says "Overdue unpaid debts", not "Overdue debts"; the assertion string changed.
- Not yet run: the cover-shortfall assertions after the crash point (expected cover 0.2000); WalletEntryLabelsTest (script not run).
- Uncommitted groups: Paystack deposits and terms page; revised rules (Steps 1-4); partner principal on the wallet. Effective date unset (live pool stays on the 5% rule). ARBITRAGE_CYCLE_DAYS=1 still in .env.



### 2026-12-05 — Arbitrage: Diagnose Tests Fixed; Partner Dashboard and Principal Withdrawal (Slices 1-3) — VERIFIED (test level)
- Diagnose: the one-day-cycle "no pool" report was test data, not a defect. Old test days (20, 22, 23 Nov) predate every deposit and 20 Nov was a loss day. Fix is configuration: ARBITRAGE_CUTOVER_DATE=2026-12-04 (run with ARBITRAGE_CYCLE_DAYS=1 to test, then revert to 6). Remittances do not create business days.
- ArbitrageDiagnoseCommandTest: 2 failures fixed in the test only. `expectsOutputToContain` matched one phrase per output line, so two expectations on one line failed. Now 9 passed / 24 assertions.
- Slice 1 (no schema): dashboard section for partners (dashboard/partials/arbitrage-partner), "How it works" explainer, partner-page progress card ("N of 6 business days complete", earned as a share of principal). ArbitragePartnerController::show passes `position` and `cycle`; existing inline calculations left alone.
- Slice 2a: migration 2026_12_05_100000 (arbitrage_principal_withdrawals: one open request per partner via is_open_slot, requested_on, matures_on, release and cancel audit, unique links to the principal and wallet entries), ArbitragePrincipalWithdrawal model (daysRemaining on the Lagos date), types release and principal_release, config principal_notice_days 30 and principal_withdraw_minimum 1000. Migration ran on dev MySQL. Schema test 7 passed / 16 assertions.
- Slice 2b: permission arbitrage.principal.release (finance; super-admin automatic; admin view-only), ArbitragePrincipalWithdrawalPolicy, actions RequestPrincipalWithdrawal, CancelPrincipalWithdrawal, ReleasePrincipalWithdrawal. Rules: counted principal only, minimum NGN 1,000, one open request, release only on or after maturity, nobody releases their own request, release writes a negative principal entry and a wallet credit in one transaction, released money is not reinvestable. Principal keeps earning until release; payout then uses the existing wallet withdrawal. Actions test 13 passed. RbacTest and ArbitragePolicyTest green.
- Slice 3: ArbitragePrincipalWithdrawalController, routes arbitrage.principal.index/release and arbitrage.partner.principal.request/cancel, countdown queue (soonest first; amber at 7 days or fewer; "Ready to release" at maturity; admin view-only; finance release form), partner request/cancel card with countdown, sidebar "Principal Withdrawals". PrincipalWithdrawalHttpTest 11 passed.
- Full Arbitrage folder plus MyWalletTest (user-run): 303 passed / 1067 assertions / 0 failed. view:cache clean; git diff --check shows only older whitespace (StoreCreditAdminController.php:72 and log lines).
- Not verified: browser (partner-only dashboard, partner page and queue at phone width, a real release); Slice 1 has no dedicated render tests (PartnerDashboardTest not written).
- Not built: "principal due soon" figure on the Arbitrage Partners screen; notification emails for request and release.
- Open decisions: trim the "Where the funds are" panel (it still shows company profit, pool, stock, debts and total principal to partners); terms (draft-1) do not mention the notice window or principal withdrawal and the page text still says "only your principal is guaranteed" — needs a new terms version and legal review before go-live.
- Reminders: run migrate and RbacSeeder on every environment; ARBITRAGE_CYCLE_DAYS=1 in .env must be 6 before any real finalize; arbitrage.rules.effective_date still unset (live pool on the 5% rule); all arbitrage work remains uncommitted; push blocked by the git credential issue.

### 2026-12-05 — Arbitrage Partners Screen: Principal Due Soon — VERIFIED (test level)
- ArbitragePartnerAdminController passes the open principal withdrawals, their count and total. The partners view gains a summary banner (total waiting, request count, link to the countdown for viewers) and a "Principal withdrawal" column (amount, days remaining, amber at 7 days or fewer, "Ready to release" at maturity).
- PartnersDueSoonTest 2 passed; with ArbitragePoolHttpTest: 16 passed / 71 assertions. Backups in /tmp/*.duesoon.bak.
- Not verified: browser at phone width.
- Still open: Slice 1 render tests; trim the "Where the funds are" panel (still shows partners company profit, pool, stock, debts, total principal); terms version and legal review for the notice window; notification emails for request and release; browser checks; ARBITRAGE_CYCLE_DAYS back to 6 before any real finalize; all arbitrage work uncommitted; push blocked by the credential issue.

### 2026-12-05 — Partner Expected Return and Capital Deployed — VERIFIED (test level, arithmetic only)
- Added ArbitrageExpectedReturn (read-only, one partner's own data): counted capital in the current cycle, and an estimate from the partner's own credits over 365 days, weighted by principal and cycle days. Shows expected return this cycle (percent and naira), and the yearly rate at that pace. Yearly figure is capped at arbitrage.rules.annual_cap once the revised rules are in force. "Not enough history yet" when there is no credited cycle. Labelled an estimate, not a promise. No company-wide figures are used.
- Card (arbitrage/partner/expected) included on the partner page and the partner dashboard section.
- ArbitrageExpectedReturnTest 5 passed; with ArbitrageHttpTest, ArbitrageFundsViewTest and PrincipalWithdrawalHttpTest: 41 passed / 157 assertions.
- The build script aborted a second time on "already exists" (an earlier run had created the files); view includes to be confirmed by grep.
- Not verified: browser; end-to-end forUser() with real pools and shares (no test yet); legal review of the estimate wording.
- Open: trim the "Where the funds are" panel (still shows partners company profit, pool, stock, debts, total principal); new terms version for the notice window; notification emails; Slice 1 render tests; ARBITRAGE_CYCLE_DAYS back to 6; all arbitrage work uncommitted; push blocked by credentials.

### 2026-12-05 — Partner Page: Funds Panel Trimmed; Expected Return Card Wired — VERIFIED (test level)
- Expected-return card confirmed included once each in arbitrage/partner/show and dashboard/partials/arbitrage-partner (grep). ArbitrageExpectedReturnTest 5 passed (arithmetic only).
- "Where the funds are" (arbitrage/partner/funds.blade.php) trimmed to the partner's own data: principal counted, credited and annualised per cycle, plus the trailing-year line. Removed from the page: company total vs proportional share table, cover ratio, company profit and pool columns. Backup /tmp/funds.blade.php.trim.bak.
- ArbitrageFundsView and its data are unchanged; the controller still passes the company position to the view but nothing renders it. Class-level tests unaffected.
- ArbitrageFundsViewTest: 2 tests rewritten (they asserted removed text); they now assert the partner's own figures and that stock, unpaid sales, cash, debts, total partner principal, company profit and cover are not shown. 11 passed / 53 assertions. ArbitrageHttpTest still green.
- Not verified: browser (dashboard, partner page, phone width).
- Open: the footer still says "Only your principal is guaranteed" (legal risk; recommend removing until terms and legal review are done); optional removal of company data at the source (ArbitrageFundsView position); new terms version for the notice window; notification emails for principal request/release; Slice 1 render tests; end-to-end ArbitrageExpectedReturn::forUser test with real pools; ARBITRAGE_CYCLE_DAYS back to 6 before any real finalize; arbitrage work uncommitted; push blocked by credentials.

### 2026-12-05 — Partner Earnings Not Showing: Diagnosis (no code change)
- Partner wallet/withdrawal routes are under auth+active only; nothing blocks partner-only accounts. Wallet pages read the real ledger, so a partner_profit entry shows in Current balance and Available to withdraw.
- Cause: no pool finalized (pools 0, Jerry's wallet entries empty). Principal withdrawal is the separate 30-day path.
- Config slip found: ARBITRAGE_CUTOVER_DATE had been set to "1", which re-queued the old test days. Corrected to 2026-12-04.
- With ARBITRAGE_CYCLE_DAYS=1 the diagnose preview shows cycle 4 Dec ready: net profit NGN 14,721.99, pool NGN 736.10 (5% rule), principal counted NGN 122,000 (Jerry only; Jonah's deposit confirmed 4 Dec does not count), share NGN 736.10. Nothing written yet.
- Pending: finance finalizes on the Arbitrage Pools screen; then check Jerry's wallet shows NGN 736.10 and the wallet withdrawal minimum. Revert ARBITRAGE_CYCLE_DAYS to 6 afterwards.

### 2026-12-06 — Store Debts: Additions to an Existing Debt — backend VERIFIED (focused), page IMPLEMENTED
- Migration 2026_12_06_100000 (store_debt_additions, append-only), StoreDebtAddition, StoreDebt::totalOwed/outstandingAmount include additions, StoreDebtPolicy::addAmount (active coordinator, open debt), RecordStoreDebtAddition (reason >= 10 chars), route stores.debts.add, StoreDebtController::addAmount and index totals. Settled and cancelled debts cannot be topped up. Original amount is immutable.
- User-run: `php artisan test tests/Feature/Stores --filter=Debt`: 32 passed / 190 assertions.
- Debts page: Add amount button and dialog, addition history, amount and still-owed include additions (script debt_add_ui.py; results pending).
- Not done: action and HTTP tests for additions; credit top-ups (linked offers); oldest-first repayment allocation; charts.

### 2026-12-06 — Store Debts: Additions to an Existing Debt — VERIFIED (test level)
- Backend (migration store_debt_additions, StoreDebtAddition append-only, StoreDebt::totalOwed/outstandingAmount, StoreDebtPolicy::addAmount, RecordStoreDebtAddition, route stores.debts.add) plus debts page: Add amount button and dialog, addition history, Amount and Still owed include additions. The first UI script aborted on an indentation anchor (no files written); corrected and applied.
- Tests (user-run): StoreDebtAdditionModelTest 3, RecordStoreDebtAdditionTest 7 passed / 31 assertions; existing debt tests 32 passed / 184 assertions after the view edit.
- Rules: active coordinator only; open debts only (settled and cancelled refused); reason >= 10 chars; original amount immutable; overpayment check and settling use the new total.
- Not verified: browser (dialog, reopen after error, mobile card). Not built: credit top-ups (linked offers), oldest-first repayment allocation, charts.
- Uncommitted. Branch wip/coordinator-check-offers is unpushed.

grep -n "canOperateStock\|canCloseEarlierDays\|dailyCashToday" app/Http/Controllers/StoreController.php
sed -n 626,640p resources/views/stores/show.blade.php
sed -n 690,725p resources/views/stores/show.blade.php
grep -rn "data-open-dialog" resources/views/stores/pool/show.blade.php | head -3

### 2026-12-06 — Store Day Reopen: Backend VERIFIED; Button IMPLEMENTED (tests pending)
- php artisan test StoreReopenDayTest: 11 passed / 46 assertions; StoreLateCloseTest + StoreDailyCashTest: 19 passed / 106 assertions (user-run). Migration 2026_12_06_120000 ran on dev. Route stores.daily-cash.reopen registered.
- Added canReopenDay flag in StoreController (ReopenStoreDay::allowed) and a separate "Reopen business day" card on stores/show (details form, reason, spinner), shown to the coordinator, admin and super-admin on a closed day only.
- Tests written: StoreReopenDayGuardsTest (pending/confirmed remittance block, rejected does not), StoreReopenDayUiTest (4). Results pending.
- Not covered: finalized store-pool and arbitrage cycle blocks (fixtures need the cycle schemas); browser check; reopen history on the store page; the "Closed by" time uses updated_at.
- Uncommitted. Push blocked by the credential issue.

### 2026-12-06 — Store Day Reopen: Backend and Button VERIFIED (test level)
- `php artisan test tests/Feature/Stores` (user-run): 545 passed / 2162 assertions / 0 failed. Includes StoreReopenDayTest (11), StoreReopenDayGuardsTest (3: pending and confirmed remittances block, rejected does not), StoreReopenDayUiTest (4: coordinator and admin see the card on a closed day; hidden while open and for assistants).
- Admin who is not store staff reaches the card (dailyCashToday loads for admins; admin role holds the access needed). StoreLateCloseTest and StoreDailyCashTest unchanged and green.
- Arbitrage-cycle guard test written (StoreReopenDayArbitrageGuardTest, 2); result pending. Arbitrage days are stored by date only, so a finalized date blocks reopening for every store.
- Not covered: finalized store-pool cycle guard (schema of store_pool_cycles needed); browser check; reopen history display on the store page; the "Closed by" time on the card uses updated_at.
- Uncommitted. Push blocked by the credential issue. docs/PRODUCTION_LOG.md has a blank line at EOF (git diff --check).

### 2026-12-06 — Store Day Reopen: Guards VERIFIED (test level)
- StoreReopenDayArbitrageGuardTest: 2 passed / 6 assertions (user-run): a day inside a finalized arbitrage cycle cannot be reopened; a cycle on another date does not block.
- StoreReopenDayPoolGuardTest written (store-pool cycle block; another store's cycle does not block); result pending.
- All rules in the approved design now have tests. Remaining: browser verification; switch the closed-day "Closed by" time from updated_at to closed_at; optional reopen history line on the store page; commit (stage by name) and push (credential issue).

### 2026-12-06 — Store Day Reopen: All Guards VERIFIED; Closed-At Display Fix
- `php artisan test tests/Feature/Stores --filter=Reopen` (user-run): 25 passed / 86 assertions: StoreReopenDayTest 11, GuardsTest 3 (remittances), PoolGuardTest 2, ArbitrageGuardTest 2, UiTest 4, plus the two other "Reopen" matches already in the suite (StoreCreditDialogReopenTest, StoreStaffHttpTest).
- Fix: the closed-day card on stores/show now shows closed_at in the store timezone (fallback updated_at for legacy rows) instead of updated_at in UTC. StoreClosedAtDisplayTest added; result pending.
- Remaining: browser verification (coordinator and admin reopen, short reason error, remittance block message, assistant sees no card, phone width); optional reopen history line; commit (stage by name; check shared files for unrelated hunks) and push (credential issue).

### 2026-12-06 — Reopen Guards, Commit Split and Stash Incident: Catch-Up Entry
- Store day reopen guards VERIFIED (user-run): StoreReopenDayArbitrageGuardTest 2 passed / 6 assertions, StoreReopenDayPoolGuardTest 2 passed / 6 assertions; `--filter=Reopen` 25 passed / 86 assertions. Closed-at display fix: StoreClosedAtDisplayTest 1 passed; `--filter="Reopen|DailyCash|LateClose|ClosedAt"` 45 passed / 194 assertions.
- Commits (unpushed): 2713cc7 store day reopen; 8e7dfd5 debt additions + debts page redesign (stash proof 37 passed / 202 assertions); a6348e6 credit top-ups + parent_offer_id migration + credit page redesign (stash proof 150 passed / 2 unrelated failures); b5b3635 terms page heading + submitted-notice email no longer shows account digits (stash proof 21 passed / 123 assertions).
- 2713cc7 staged routes/web.php whole, so it registered stores.credit.top-up and stores.debts.add before their handlers existed; fixed by 8e7dfd5 and a6348e6.
- Pristine-HEAD run (user-run): `php artisan test tests/Feature/Stores` 550 passed / 2176 assertions / 0 failed at b5b3635. Before b5b3635, two tests failed only because restyled views were uncommitted; the committed notice email showed "ending <last four>" of the account to admins, now removed.
- Incident: `git stash pop` aborted because docs/PRODUCTION_LOG.md changed in the working tree during the test run; a later `git stash apply` was refused because the 35 restyle files were already modified (cause unknown). `git diff --stat stash@{0} -- . ':!docs/PRODUCTION_LOG.md'` printed nothing, so the working tree matched the stash. The log was restored from the stash copy. A 6-line entry written during the test run was lost (its /tmp copy vanished) and is superseded by this entry.
- Process: exclude the log from proof stashes (`git stash push --include-untracked -- . ':!docs/PRODUCTION_LOG.md'`).
- Not verified: browser (reopen card for coordinator and admin, short-reason error, remittance block message, assistant sees no card, phone width; debt Add amount dialog; credit top-up button); the reopen history line is undecided; push (credential issue; 4 commits ahead of origin).
- Still uncommitted: about 33 restyle-only views, StoreCreditAdminController whitespace, scripts/deploy-server.sh, three untracked files (stray StockItemController.php.partial_20261130_143008, scripts/diag_store_cash.php, scripts/run_suite_sharded.sh), and this log.

### 2026-12-06 — Store Day Reopen: BROWSER VERIFIED (user-reported)
- Browser walkthrough passed (user-reported; per-step details not itemised): coordinator and admin reopen with a reason, short-reason error, day usable again and closable, remittance block, assistant sees no card, phone width.
- Store day reopen is COMPLETE: backend, guards (remittance, store pool cycle, arbitrage cycle), Reopen card, Lagos closed-at display; tests 45 passed / 194 assertions; Stores folder 550 passed / 2176 assertions at b5b3635.
- Open, not blocking: optional reopen history line on the store page (undecided, not built); push (credential issue; 5 commits ahead of origin).
- Next: group and commit the ~33 uncommitted restyle views; fix StoreCreditAdminController trailing whitespace.

### 2026-12-06 — SCOPE CHANGE: Charts on Debts, Credit and Sales; Admin-Only Sales Profit — DESIGN PRESENTED
- Requested: charts on the debts and credit pages and the sales page; profit from sales calculated and shown only to admin or super-admin; store coordinators must not see it unless they are admins.
- Proposed: new viewProfit ability (admin or super-admin role, active user), profit data computed only when allowed (never in HTML or chart JSON otherwise); gross profit = line revenue minus cost snapshot, uncosted lines flagged; debts and credit charts from existing data, no schema change; reuse chart partial and factory.
- Open: finance access (default no); the store dashboard already shows margin and COGS to coordinators (hide too? recommended yes); coordinator-visible cost on stock pages.
- Paused: restyle view commit grouping; push (credential issue).
- No code changed.

### 2026-12-06 — Sales Profit Data: Margin Rounding Bug Found by Tests
- `php artisan test StoreProfitPolicyTest SalesProfitDataTest StoreSalesProfitPageTest` (user-run): 11 passed / 3 failed / 40 assertions. StoreProfitPolicyTest 3 passed (fixture fix worked) and StoreSalesProfitPageTest 4 passed.
- Real defect: margin percent truncated (bcdiv), so 700/1500 gave 46.6 instead of 46.7. Fixed by working to three decimals and rounding half up to one.
- Test defects: the uncosted-lines test put one item on two lines of a sale (unique per sale and item); the item-ranking test expected a description, but the chart labels use the stock code (stock_items.name, as SalesChartData does).
- Fix applied via script; results pending. Note: the store dashboard margin calculation also uses bcdiv and may truncate; to be checked.
- Open: hide COGS and margin on the store dashboard from non-admins (recommended, awaiting approval); debts and credit charts; browser check. All uncommitted.

### 2026-12-06 — Arbitrage Return Cap: DESIGN PRESENTED (awaiting approval)
- Concern: live 5% rule has no cap; a partner's yearly return can exceed 180% when profit is large relative to principal.
- Proposed: activate the revised rules with annual cap 30% (cap = principal at cycle start x 30% x elapsed days / 365), excess to company reserve, no carry-forward, future effective date, new terms version and partner notice. Fixed per-cycle payout not recommended (obligates payment in loss weeks).
- Open: pool rate (15% vs 5%), effective date, legal review, ARBITRAGE_CYCLE_DAYS back to 6.
- No code changed.

### 2026-12-06 — Arbitrage Return Cap Step 1: config script supplied (not yet run or verified)
- Inspection: terms gate already enforced in SubmitArbitrageDeposit, ReinvestArbitrageEarnings, InitializeArbitragePaystackDeposit, RequestPrincipalWithdrawal; ArbitragePoolRules already caps pool at principal x annual_cap x elapsed days / 365.
- Script: rules annual_cap default 0.15 -> 0.30; terms_version draft-1 -> draft-2; "Only your principal is guaranteed" removed from arbitrage/partner/funds.blade.php; .env ARBITRAGE_RULES_EFFECTIVE_DATE=2026-12-04; ArbitrageReturnCapTest (5). Backups /tmp/*.cap1.bak.
- Pending: run results; terms page rewrite; terms-updated email and banner; show.blade.php:64 wording; simulate with cycle days 6.
- Reminders: ARBITRAGE_CYCLE_DAYS=1 in .env must be 6 before any real finalize; terms remain draft pending legal review; arbitrage work uncommitted.

### 2026-12-06 — Arbitrage Return Cap Step 1: terms wording applied; 2 test defects diagnosed
- Applied (user-run): terms page draft-2 wording (15% after overdue debts, 30% ceiling, 30-day principal notice), partner page line-64 wording, cap test excess 74298.08. ArbitrageReturnCapTest + ArbitrageTermsPageTest: 7 passed / 18 assertions.
- Diagnosed: ArbitrageDepositTest used draft-2 as the "new" version (now the default); PrincipalWithdrawalHttpTest asserted absence of "Give notice", which also appears in the card header text. Both are test defects; fixes supplied (draft-3; button-markup assertion), not yet run.
- Pending: terms-updated email, notify command, partner-page banner, on-screen 30% estimate cap, simulate with cycle days 6, browser check.
- Reminders: ARBITRAGE_CYCLE_DAYS=1 in .env must be 6 before any real finalize; terms are a draft pending legal review; arbitrage work uncommitted.

### 2026-12-06 — Arbitrage terms-updated notice: state reconciled
- Found (user-run ls): ArbitrageTermsUpdated mailable (syntax OK), terms-updated email view and NotifyArbitrageTerms command exist from the first run (05:47); funds test already asserts the guarantee sentence is absent. Only ArbitrageTermsNoticeTest was missing; written by a separate script.
- Results pending (notice test, funds view test, dry-run).
- Real send held until legal review of the terms.

### 2026-12-06 — Arbitrage terms: lawyer approval reported; finalizing (no code changed)
- `php artisan test tests/Feature/Arbitrage` (user-run): 312 passed / 1108 assertions / 0 failed.
- On-screen yearly estimate already follows rules.annual_cap (0.30); no change needed.
- User reports a Nigerian lawyer approved the terms (no document seen). To finalize: replace bracketed placeholders with the lawyer's wording, set a non-draft ARBITRAGE_TERMS_VERSION (e.g. v1-2026-12), then notify partners (dry run first).
- Open: ARBITRAGE_CYCLE_DAYS back to 6; browser checks; commit.

### 2026-12-06 — Arbitrage terms merge APPLIED; 1 stale test
- Terms body replaced with 21 sections (user-run). ArbitrageTermsContentTest 2 passed; ArbitrageTermsNoticeTest 4 passed. ArbitrageTermsPageTest failed only on "No guaranteed returns" (section renamed "...no guaranteed returns"); test fix supplied.
- Brackets remain for: CAC name, ID collection, Paystack fees, principal protection, risk allocation, notice start, arbitration seat, dispute costs. Version draft-2; no partner email.

### 2026-12-06 — Arbitrage Automatic Reinvestment: DESIGN PRESENTED (awaiting approval)
- Requested: partners can choose to automatically reinvest their earnings.
- Proposed: opt-in setting (25/50/75/100 percent, default off) on arbitrage_partners with an append-only change log; reinvestment runs at pool finalization from the just-credited share, in one transaction with the wallet debit and principal credit; failures for one partner are recorded as skipped with a reason and never block finalization; one record per pool share (unique key); effective date = finalized cycle's last business date; applies from the next finalization; skip amounts under NGN 1,000; partner email; feature flag arbitrage.auto_reinvest_enabled default off until the lawyer confirms the terms cover automatic reinvestment.
- Open: five defaults above; whether current terms cover automatic reinvestment.
- Unresolved from earlier: result of the dashboard profit-gate fix (StoreDashboardProfitGateTest); stock-page unit-cost decision; debts and credit charts.
- No code changed.

### 2026-12-06 — Arbitrage Automatic Reinvestment Step 1: Schema, Models, Config — IMPLEMENTED (tests pending)
- Inspection read: FinalizeArbitragePool writes each share and its partner_profit wallet entry in one transaction (reinvestment will hook in after the credit); staff_wallet_entries.arbitrage_pool_share_id is already used by the credit, so arbitrage_auto_reinvestments carries its own unique link to the share; ReinvestArbitrageEarnings locks user then partner while finalization locks partners first, so step 3 must lock the partners' user rows in id order first to avoid a deadlock.
- Defaults applied: percentages 25/50/75/100 (0 = off, default); skip under NGN 1,000 and leave in wallet; effective date = finalized cycle's last business date; applies from the next finalization; feature flag arbitrage.auto_reinvest_enabled default off (env ARBITRAGE_AUTO_REINVEST_ENABLED) until the lawyer confirms the terms cover it.
- Added migration 2026_12_06_130000 (arbitrage_partners.auto_reinvest_percent; arbitrage_reinvest_settings append-only log; arbitrage_auto_reinvestments with unique share, wallet and principal links), ArbitrageReinvestSetting and ArbitrageAutoReinvestment (append-only), ArbitragePartner field and AUTO_REINVEST_PERCENTS, config flag, ArbitrageAutoReinvestSchemaTest (5). Results pending.
- Not built: settings action, finalization hook, email, partner-page toggle, wallet display. Nothing reads the new setting, so the pool and manual reinvestment are unchanged.
- Unresolved from earlier: result of StoreDashboardProfitGateTest (coordinator dashboard may error until the view fix is confirmed); stock-page unit-cost decision; debts and credit charts. Uncommitted; push blocked by the credential issue.

### 2026-12-06 — Arbitrage Automatic Reinvestment Step 3: Hook VERIFIED with the Flag Off
- `php artisan test tests/Feature/Arbitrage` (user-run): 329 passed / 1160 assertions / 0 failed (319 existing + 5 schema + 10 settings tests). The finalization hook is therefore inert with arbitrage.auto_reinvest_enabled off.
- Not yet verified: the flag-on behaviour (reinvestment, skips, savepoint failure isolation, effective date). AutoReinvestFinalizeTest to be written once the profit resolver shape in FinalizeArbitragePoolTest is seen (paste of lines 95-140 and the resolver code requested).
- Not built: notification email, partner-page toggle, wallet display. Flag off by default. Unresolved from earlier: StoreDashboardProfitGateTest result, stock-page unit-cost decision, debts and credit charts. Uncommitted; push blocked by the credential issue.

### 2026-12-06 — Arbitrage Automatic Reinvestment: Withdrawal Fixtures Read
- StaffWithdrawal fillable fields, casts, cents/openCents and the staff_withdrawals schema read (requires a payout_account_id row in staff_payout_accounts plus snapshot fields bank_name, account_name, account_last_four, requested_at).
- Plan for the real no_balance test: wallet ledger 10,000 from an earlier cycle, an open withdrawal of 15,000 written directly, finalization credits 10,000 more, available becomes 5,000 which is below the 10,000 reinvestment, so the record is skipped with no_balance and the credit stays in the wallet.
- Waiting on the staff_payout_accounts schema so the test fixture does not guess required columns.
- Next after that: partner notification email (reinvested or kept in the wallet with the reason), partner-page toggle, wallet display, browser check. Flag stays off until the lawyer confirms the terms.
- Unresolved from earlier: StoreDashboardProfitGateTest result, stock-page unit-cost decision, debts and credit charts. Uncommitted; push blocked by the credential issue.

### 2026-12-06 — Arbitrage Automatic Reinvestment: Real no_balance Tests Written (results pending)
- Replaced the placeholder with real tests using a payout account and an open withdrawal written directly: open 15,000 against a 20,000 ledger leaves 5,000 available, below the 10,000 reinvestment, so the record is skipped with no_balance, nothing moves and the withdrawal is untouched; open 5,000 and open 10,000 (exactly the available balance) both reinvest. Fixture fields from the staff_payout_accounts and staff_withdrawals schemas (bank_code, account_number, last_four, usable_from; snapshot bank_name, account_name, account_last_four, requested_at). Results pending; full Arbitrage folder expected 331 passed.
- Still not covered: failure isolation (savepoint, SKIP_ERROR), verified by reading only.
- Next: partner email (ArbitrageAutoReinvested, needs ArbitragePoolShareCredited mailable and view for the layout), partner-page toggle, wallet display, browser check. Flag stays off until the lawyer confirms the terms.
- Unresolved from earlier: StoreDashboardProfitGateTest result, stock-page unit-cost decision, debts and credit charts. Uncommitted; push blocked by the credential issue.

### 2026-12-06 — Arbitrage Automatic Reinvestment: no_balance Tests VERIFIED; Partner Email IMPLEMENTED (tests pending)
- `php artisan test tests/Feature/Arbitrage` (user-run): 342 passed / 1211 assertions / 0 failed, including the real no_balance tests (open 15,000 skips with no_balance; open 5,000 and exactly 10,000 reinvest).
- Added ArbitrageAutoReinvested mailable and emails/arbitrage/auto-reinvested view (modelled on pool-share-credited): says how much was reinvested and that it counts from the next cycle under the principal notice rule, or that the money stayed in the wallet and why in plain words (below minimum, terms outdated, profile inactive, reserved for a withdrawal, technical problem); no return promises. ArbitrageNotifier::autoReinvested queues one notice per record after commit to active partners with an email, via SendArbitrageMail; a notice failure is logged and never undoes finalization. Hooked after the pool notice in FinalizeArbitragePool.
- Tests pending (queue-fake style from ArbitrageNotificationTest requested). Failure isolation (SKIP_ERROR) still verified by reading only.
- Not built: partner-page toggle, wallet display, browser check. Flag arbitrage.auto_reinvest_enabled stays off until the lawyer confirms the terms cover automatic reinvestment.
- Unresolved from earlier: StoreDashboardProfitGateTest result, stock-page unit-cost decision, debts and credit charts. Uncommitted; push blocked by the credential issue.

### 2026-12-06 — Arbitrage: Auto-Reinvest Toggle Diagnosis; KYC Before Deposit — DESIGN PRESENTED
- Toggle missing because the partner-page UI was never built and the flag is off by default. Settings action and hook exist. No code changed.
- KYC (BVN, NIN, ID, selfie, source of funds, next of kin) required before any deposit: encrypted values with hashes, manual review, new permission arbitrage.kyc.review, no self-review, view logging, gate in deposit actions.
- Awaiting: verification method, existing-partner policy, manager-recorded deposits, required items, legal confirmation.

### 2026-12-06 — Arbitrage: Auto-Reinvest Toggle Diagnosis; KYC Before Deposit — DESIGN PRESENTED
- Toggle missing because the partner-page UI was never built and the flag is off by default. Settings action and hook exist. No code changed.
- KYC (BVN, NIN, ID, selfie, source of funds, next of kin) required before any deposit: encrypted values with hashes, manual review, new permission arbitrage.kyc.review, no self-review, view logging, gate in deposit actions.
- Awaiting: verification method, existing-partner policy, manager-recorded deposits, required items, legal confirmation.


### 2026-12-07 — Arbitrage: KYC Step 1 Files Written; Auto-Reinvest Minimum Removal — DESIGN PRESENTED
- KYC Step 1 script ran (user-run): migration, two models, schema test and config block written; config backup config/arbitrage.php.kyc1.bak. Migration and tests not yet run.
- Toggle card confirmed present (resources/views/arbitrage/partner/auto-reinvest.blade.php).
- Requested: automatic reinvestment must not skip amounts under NGN 1,000. Manual minimum unchanged. Amounts rounding to 0.00 still skipped. Side effect flagged: principal withdrawal minimum NGN 1,000 can strand small principal; decision pending. No code changed.

### 2026-12-07 — Arbitrage: KYC Migration Fix; Auto-Reinvest Minimum Removed — IMPLEMENTED (not yet verified)
- KYC schema test (user-run): 9 passed / 16 assertions (SQLite). MySQL migrate failed: 1067 invalid default for submitted_at (implicit CURRENT_TIMESTAMP on first NOT NULL timestamp). Fix: dateTime for consented_at, submitted_at, reviewed_at, viewed_at. Re-run pending.
- Auto-reinvest: minimum removed from the automatic path only (FinalizeArbitragePool); manual minimum 1,000 unchanged; amounts rounding to 0.00 still skipped. Principal withdrawal minimum decision pending (recommend waiving it for a full-principal withdrawal).

### 2026-12-07 — Arbitrage: KYC Migration VERIFIED (MySQL); Auto-Reinvest Minimum Removed — IMPLEMENTED
- KYC migration fixed (dateTime for four timestamps) and ran on MySQL in 14s; unique keys confirmed; ArbitrageKycSchemaTest 9 passed / 16 assertions (user-run).
- FinalizeArbitragePool: automatic reinvestment now skips only when the amount rounds below 0.01 (reason code below_minimum reused). Manual minimum unchanged.
- AutoReinvestFinalizeTest: 12 passed, 1 failed on a wrong constant (STATUS_REINVESTED does not exist); fix supplied, result pending.
- Open: principal withdrawal minimum decision; KYC Step 2 (permission, policy); ARBITRAGE_CYCLE_DAYS=1 to be set back to 6.

### 2026-12-07 — Arbitrage: Auto-Reinvest Minimum Removed and KYC Step 1 — VERIFIED (test level)
- `php artisan test tests/Feature/Arbitrage` (user-run): 364 passed / 1263 assertions / 0 failed, including ArbitrageKycSchemaTest (9) and AutoReinvestFinalizeTest "a small amount is still reinvested" (STATUS_DONE).
- Automatic reinvestment skips only amounts rounding below 0.01 (reason below_minimum reused); manual minimum 1,000 unchanged.
- KYC tables migrated on MySQL (unique keys kyc_bvn_approved_unique, kyc_nin_approved_unique, user_id+revision confirmed).
- Open: mail line 47 missing full stop (fix supplied); principal withdrawal minimum decision; KYC Step 2; ARBITRAGE_CYCLE_DAYS back to 6; all arbitrage work uncommitted; .bak files to delete.

### 2026-12-07 — Arbitrage KYC Step 2: Permission and Policy — IMPLEMENTED (not yet verified)
- Decisions (user): principal withdrawal rules unchanged (no waiver); admin, finance and super-admin all hold KYC review rights.
- Added permission arbitrage.kyc.review (RbacSeeder definition; granted to admin and finance blocks; super-admin automatic), RbacTest list entry, ArbitrageKycSubmissionPolicy (submitOwn, view masked, viewSensitive, approve/reject/review pending-only, never own record), ArbitrageKycPolicyTest (8). Written by anchor-checked script; backups *.kyc2.bak. Results pending.
- Not built: submit/review actions, deposit gate, screens, emails. Gate flag arbitrage.kyc.required_for_deposits stays off.
- Deploy: run RbacSeeder on every environment.

### 2026-12-07 — Arbitrage KYC Step 2: Permission and Policy — VERIFIED (test level)
- `php artisan test tests/Feature/RbacTest.php tests/Feature/Arbitrage/ArbitrageKycPolicyTest.php` (user-run): 23 passed / 194 assertions. RbacSeeder re-run on dev.
- arbitrage.kyc.review held by admin, finance and super-admin; policy auto-discovered; no review of own record; pending only.
- Principal withdrawal rules unchanged (user decision).
- Next: Step 3 SubmitArbitrageKyc (design presented; awaiting SubmitArbitrageDeposit, config/banks.php and AcceptArbitrageTerms output). Gate flag still off. Uncommitted; ARBITRAGE_CYCLE_DAYS=1 still to revert.

### 2026-12-07 — Arbitrage KYC Step 3: SubmitArbitrageKyc — VERIFIED (test level)
- `php artisan test tests/Feature/Arbitrage/ArbitrageKycSubmitTest.php` (user-run): 12 passed / 67 assertions.
- Not covered: concurrent submissions (user-row lock and user_id+revision unique key only); the 5 MB limit.
- Next: Step 4 (ApproveArbitrageKyc, RejectArbitrageKyc, RecordArbitrageKycView), design presented, awaiting CONTINUE and the view-before-approve decision. No routes, screens, emails or deposit gate yet; gate flag off. Uncommitted.

### 2026-12-07 — Arbitrage KYC Step 4: Review Actions — IMPLEMENTED (not yet verified)
- Added RecordArbitrageKycView (logs first, then returns data), ApproveArbitrageKyc (locked row, policy, reviewer must have logged identity_numbers and id_document views, duplicate approved BVN/NIN refused generically, unique-key violation mapped to the same error), RejectArbitrageKyc (reason 10-500), ArbitrageKycReviewTest (11). Results pending.
- Not built: controllers/routes/screens, emails, deposit gate (flag off).

### 2026-12-07 — Arbitrage KYC Step 4 VERIFIED (folder level); Step 5 Deposit Gate — IMPLEMENTED (not yet verified)
- `php artisan test tests/Feature/Arbitrage` (user-run, tail only): 395 passed / 1390 assertions = 364 + policy 8 + submit 12 + review 11. Review test file's own line not seen.
- Step 5: ArbitrageKycGate (flag arbitrage.kyc.required_for_deposits, approved status only) called in SubmitArbitrageDeposit inside the locked transaction; covers manager-recorded deposits. ArbitrageKycGateTest (5). Results pending.
- Not gated yet: InitializeArbitragePaystackDeposit (file not seen). Keep the flag off until the Paystack path, form and review queue exist.

### 2026-12-07 — Arbitrage KYC Step 5b: Paystack Gate — VERIFIED (folder level)
- `php artisan test tests/Feature/Arbitrage` (user-run): 404 passed / 1405 assertions = 400 + ArbitrageKycPaystackGateTest 4. Both deposit paths gated when arbitrage.kyc.required_for_deposits is on.
- Step 6 design presented (partner form with no-echo of sensitive fields, review queue, reveal-via-logged-POST, authorized document streaming, no-store headers). Awaiting route/controller/view conventions. No code changed. Flag stays off; uncommitted.

### 2026-12-07 — Arbitrage KYC Step 6a: Partner Form and Status Card — IMPLEMENTED (not yet verified)
- Added ArbitrageKycController (create/store, no-store header, errors redirect with input excluding BVN, NIN, account number and files), routes arbitrage.partner.kyc.create/store (throttle 6/min), form view, status card included on the partner page (shown even with the gate off), ArbitrageKycPartnerHttpTest (7). Results pending. Consent text is a marked draft placeholder.
- Not built: review queue, reveal/document routes, emails, reviewer sidebar entry. Gate flag stays off.

### 2026-12-07 — Arbitrage KYC Step 6b: Review Queue — IMPLEMENTED (not yet verified)
- Added ArbitrageKycReviewController (queue, masked detail, logged reveal POSTs for identity numbers and payout account, logged streaming of ID/selfie, approve, reject), routes arbitrage.kyc.* (reveal/file throttled 30/min), two views, sidebar "KYC Reviews" (viewAny), ArbitrageKycReviewHttpTest (10). All sensitive responses send no-store; nothing sensitive goes into session/flash. Results pending.
- Not built: emails, deposit-card notice, browser verification. Gate flag stays off; consent wording still draft.

### 2026-12-07 — Arbitrage KYC Step 6b: Review Queue — VERIFIED (folder level)
- `php artisan test tests/Feature/Arbitrage` (user-run): 421 passed / 1495 assertions = 411 + ArbitrageKycReviewHttpTest 10.
- Step 7 (submitted/approved/rejected emails, queued after commit, no sensitive data) designed; awaiting notifier, mailable, job and test conventions. Browser verification not done; flag off; consent wording draft; uncommitted.

### 2026-12-07 — Arbitrage KYC Step 7: Emails — IMPLEMENTED (not yet verified)
- Added ArbitrageKycSubmitted (active reviewers except the submitter; account name only) and ArbitrageKycReviewed (partner; approved or rejected with escaped reason), two views, ArbitrageNotifier::kycSubmitted/kycReviewed, DB::afterCommit hooks in Submit/Approve/Reject actions, ArbitrageKycNotificationTest (6). No identity data in any email. Results pending.
- Remaining: deposit-card KYC notice, browser verification, lawyer-approved consent, flag stays off.

### 2026-12-07 — Arbitrage KYC Step 7: Emails — NOT CONFIRMED
- `php artisan test tests/Feature/Arbitrage` (user-run): 421 passed / 1495 assertions, unchanged from Step 6b; Step 7 would add 6 tests (expected 427). Script application unconfirmed; awaiting ls/grep/test output.
- Deposit-card KYC notice, browser verification, lawyer-approved consent, flag off, ARBITRAGE_CYCLE_DAYS back to 6, .bak cleanup, commit: all still open.

### 2026-12-07 — Arbitrage KYC Step 7: Emails — STILL NOT APPLIED
- Second check (user-run) identical to the first: no Step 7 files or hooks exist; folder total remains 421 / 1495. Awaiting either the script's first output line or the anchor-count diagnostics.

### 2026-12-07 — Arbitrage KYC Step 7: Emails — SCRIPT REISSUED (not yet verified)
- Cause of the earlier silent abort: ArbitrageKycReject's `return $row->fresh();` sits one indent level shallower than Approve's, so the fixed-indent anchor failed. New script uses regex anchors, reports the failing check, and passes the button label as a variable.
- Adds ArbitrageKycSubmitted, ArbitrageKycReviewed, two views, notifier methods, afterCommit hooks, ArbitrageKycNotificationTest (6). Expected folder total 427. Results pending.

### 2026-12-07 — Arbitrage KYC: Deposit-Card Notice — AWAITING VIEW LINES
- Landmarks found in partner/show.blade.php: terms prompt at 124, Paystack form 166, deposit form 201. Awaiting lines 120-128, 150-170, 195-260 to wrap both cards safely. No code changed.

### 2026-12-07 — Arbitrage KYC: Deposit-Card Notice — IMPLEMENTED (not yet verified)
- partner/show.blade.php: when the gate is on and KYC is not approved, a notice (start / waiting / rejected with reason) replaces the Paystack and Declare-deposit sections (each wrapped as a whole section in @unless); Reinvest stays. Controller passes kycBlocked. ArbitrageKycDepositNoticeTest (4). Backups *.kyc8.bak. Results pending; expected folder total 431.
- Open: browser verification, lawyer-approved consent, flag off, ARBITRAGE_CYCLE_DAYS back to 6, .bak cleanup, commit.

### 2026-12-07 — Arbitrage KYC: Reinvest Gate — VERIFIED except one stale test
- phpunit.xml pins ARBITRAGE_KYC_REQUIRED=false. `php artisan test tests/Feature/Arbitrage` (user-run): 435 passed / 1 failed / 1552 assertions. The failure was ArbitrageKycDepositNoticeTest still expecting "Reinvest earnings" while KYC blocks; the card is now hidden by design. Fix supplied (expect 436).
- Open: wallet reinvest form still visible; skip_reason column check; finalization kyc_required skip untested; browser check; lawyer consent; ARBITRAGE_CYCLE_DAYS back to 6; .bak cleanup; commit.

### 2026-12-07 — Scope Change: Stepped KYC Form and Staff Notification Bell — DESIGN PRESENTED (awaiting CONTINUE)
- Requested: (1) KYC form split into steps with JavaScript progress tracking; (2) a notification bell with linked reminders: open the day (not Sunday), close the day (open and past 5pm), remit funds (closed, nothing remitted) for coordinators; confirm remittances for admin, super-admin and finance; stock due for audit for audit-permission holders.
- Layout note: requested for the public layout; the staff shell is layouts.app, so the bell is proposed there (to confirm).
- Proposed: single-form wizard (6 steps, no server drafts, no sensitive data in browser storage, jump to failing step); computed (not stored) reminders via NotificationFeed, JSON endpoint, lazy load, audit count cached ~5 min and counts only (blind count preserved). No schema or permission changes.
- Defaults pending: assistants get open/close reminders, 17:00 Lagos reminder time in config, remit reminder for coordinators only.
- Status: DESIGN ONLY. No code changed. Last KYC test fix (deposit-notice test expecting the hidden Reinvest card) still unconfirmed.

### 2026-12-07 — Arbitrage KYC: Save Progress on Next — DESIGN REVISED (awaiting CONTINUE)
- Requested: save entered data when Next is clicked, in session rather than the database.
- Finding: sessions use the database driver, so a session draft is stored in the sessions table. Sensitive fields and files stay out.
- Proposed: encrypted session draft of non-sensitive fields only (name, date of birth, phone, address, source of funds, next of kin, bank, account name), saved through a whitelisted POST route, 2-hour expiry, cleared on submit, logout and "Start over". BVN, NIN, account number, ID document, selfie and consent are never saved. The script now makes one call, to the draft route; the static test is updated to enforce that.
- Decisions pending: confirm non-sensitive only (recommended), expiry length. Wizard script status (scripts/kyc_wizard.py run or not) unconfirmed.
- Status: DESIGN ONLY. No code changed.

### 2026-12-07 — Arbitrage KYC: Payout Account Removed; Draft Excludes Sensitive Fields — CHANGE CONTROL (awaiting files)
- Decisions (user): KYC no longer collects a payout account (the wallet withdrawal flow already does); saved progress must not include BVN, NIN or account number.
- Plan: wizard becomes 5 steps; progress drafts hold only non-sensitive fields; SubmitArbitrageKyc stops requiring or storing payout_*, and the payout-name-matches-legal-name check is dropped; review screen and any payout reveal removed; payout columns made nullable by a migration (not dropped); tests updated.
- Noted: the name-match safeguard is lost; a later optional check could compare a partner's saved payout account name with their KYC legal name.
- Status: DESIGN ONLY. No code changed. Wizard script status unconfirmed.

### 2026-12-07 — Arbitrage KYC: Payout Account Removed (Unit 1 of 3: submit side, form, wizard) — SCRIPT SUPPLIED (not yet run or verified)
- Wizard confirmed applied (6 step panels found). scripts/kyc_remove_payout.py: new migration making the four payout_* columns on arbitrage_kyc_submissions nullable (nothing dropped); SubmitArbitrageKyc no longer validates or stores payout fields and the payout-name-matches-legal-name check is removed; controller drops the banks list; form and wizard go to 5 steps (consent is step 5); ArbitrageKycWizardRenderTest updated (+1 test).
- Not done: Unit 2 review side (payout lines, payout_account reveal, other KYC tests that assert payout behaviour); Unit 3 saved progress (non-sensitive fields only).
- Expected failures in other KYC tests until Unit 2. Results pending.

### 2026-12-07 — Arbitrage KYC: Payout Account Removed (Unit 1 results and Unit 2 script) — SCRIPT SUPPLIED (not yet run or verified)
- Unit 1 ran (user-run): migration 2026_12_07_200000 DONE (payout_* columns nullable); filtered KYC run 5 failed / 82 passed / 308 assertions. Visible failures were all payout assertions (PartnerHttp never-flash list; Submit: payout_last_four, payout_bank_code and payout name tests). Fifth failure not seen (output tail cut).
- Unit 2 script scripts/kyc_remove_payout_review.py: RecordArbitrageKycView loses payout_account; review controller loses bankName; reveal route allows identity_numbers only; review view loses bank, account name and the payout block; three known tests updated; new ArbitrageKycPayoutRemovedTest (3 static tests).
- Not yet fixed: ArbitrageKycReviewTest line 73 (calls the removed payout_account reveal); other fixtures still pass payout keys to direct creates (harmless, columns kept).
- Next: Unit 3, saved progress for non-sensitive fields only.

### 2026-12-07 — Arbitrage KYC: Payout Account Removed (Unit 2 results) — VERIFIED at KYC level except two stale assertions (fix supplied)
- Unit 2 script applied; ArbitrageKycReviewTest now 11 passed / 28 assertions after swapping its payout reveal for an id_document view. ArbitrageKycPayoutRemovedTest (3 static tests) had no failures in the filtered run (inferred from the failure list).
- Two stale assertions found, not application bugs: ReviewHttpTest expected 2 logged views including the refused payout reveal (now 1: a 404 logs nothing); PartnerHttpTest expected the bank list on the form (now asserts it is absent).
- Fix script scripts/kyc_fix_http_tests.py; full Arbitrage folder result pending.
- Next: Unit 3, saved progress for non-sensitive fields only.


### 2026-12-08 — Arbitrage KYC Unit 3 (Saved Progress) Applied; Bell Reads Received
- scripts/kyc_save_progress.py applied (user-run): lint clean, 4 draft routes registered, build and view cache clean. Arbitrage folder 452 passed / 1 failed / 1615 assertions; failing test ArbitrageKycWizardRenderTest "wizard scr…" (name cut off), cause not yet read.
- Bell: topbar header at layouts.app line 176; StoreBusinessDay, StoreCashMetrics::remittanceStatus, StockAuditDue::forStore available; routes store-remittances.index, my-store.audits, stock-audits.index, my-store. Awaiting topbar lines, remittanceStatus shape, User store relation and the daily-cash columns. No bell code written.

### 2026-12-08 — KYC Wizard Test: Stale Assertion Fix; Bell Anchors Confirmed
- XMLHttpRequest hit is only the X-Requested-With header on the jQuery call (line 127); test forbidden list changed to 'new XMLHttpRequest'. Expected wizard test 8 passed, folder 453.
- Bell anchors: topbar right div (flex items-center gap-3), StoreStaff.role/ends_at, remittance store_daily_cash_record_id. Awaiting StoreCashMetrics constructor and policy lines. No bell code written.

### 2026-12-08 — Notification Bell — APPLIED; endpoint/layout VERIFIED, rules untested
- `php artisan test tests/Feature/NotificationFeedTest.php` (user-run): 4 passed / 8 assertions. Route notifications.feed registered; build and view cache clean.
- Not verified: reminder rules (open/close/remit/confirm/audit/KYC), StockAuditDue 'due' key assumption, browser behaviour. Rule tests pending fixtures. Uncommitted; .bell.bak files to delete.

### 2026-12-08 — Notification Bell: Rule Tests Written (not yet run)
- NotificationFeedRulesTest (8): open day (weekday, Sunday, opened), close at 17:00 and earlier unclosed day, remit for coordinator not assistant and cleared by a pending remittance, confirm for finance, empty for no-store users, ended assignment. Fixed Lagos time via Carbon::setTestNow. Audit and KYC items untested.

### 2026-12-07 — Notification Bell: UI Review and Fixes — SCRIPT SUPPLIED (not yet run or verified)
- Bell feed fixes verified earlier (user-run): rules test 13 + feed test 4 = 17 passed (final totals line cut off, count inferred).
- UI reviewed (partial, bell JS, controller). Problems: on phones the panel (100vw - 24px wide, anchored to the bell's right edge) very likely overflows the left edge (avatar sits to its right; avatar size not seen); a failed feed request left a blank panel. Gaps: no periodic refresh, role="menu" without menu behaviour, no focus return on Escape, no guard against overlapping requests.
- scripts/bell_ui.py: panel pinned to the sticky header on small screens (inset-x-3) and 22rem under the bell from sm up; labelled region with aria-controls; error line on failure; 5-minute refresh that pauses while the tab is hidden and refreshes on return; badge label includes the count; Escape returns focus to the bell; one in-flight request at a time. NotificationBellMarkupTest (6 static tests, including no HTML injection of server text and no browser storage). Results pending; browser check pending (phone width, failure state, real reminders).
- Still open: remit reminder uses "no remittance on the latest closed day" instead of the dashboard's owed amount (needs StoreCashMetrics::remittanceStatus()); KYC reviewer's-own-submission exclusion has no test; browser checks for KYC wizard and saved progress; many modified files uncommitted; push blocked by the credential issue.

### 2026-12-07 — Notification Bell: Remit Alignment VERIFIED; Lead and Debt Items — SCRIPT SUPPLIED (not yet run or verified)
- Verified (user-run): scripts/bell_remit_alignment.py applied; `php artisan test tests/Feature/NotificationFeedRulesTest.php tests/Feature/NotificationFeedTest.php` 20 passed / 36 assertions. The coordinator's remit reminder now follows StoreCashMetrics::remittanceStatus() (still_to_submit above zero, with the amount and close date).
- Inspected (user-run): routes (arbitrage.partner.show, arbitrage.partners.index, earnings.withdrawals.index, leads.index, store-credit.manage.index, stores.debts.index), status constants, store_credit_offers / store_debts / leads schemas, StoreDebt::outstandingAmount (includes additions and payments), seeder permissions.
- scripts/bell_due_items.py: new-leads item (status new; roles admin, super-admin, sales and leads.view) and debts-due items (open debts with a due date within 3 days or overdue and a balance; admins all active stores, capped at 5 plus a "more" line; coordinators their own store; window config('stores.due_soon_days', 3)); NotificationFeedDueItemsTest (10 tests). Results pending (expect 30).
- Next (script 2): partner terms and KYC prompts, admin unapproved-KYC count, withdrawals waiting, credits due. Needs fixtures: partner/KYC test helpers, staff_withdrawals and store_credit_repayments columns, StoreCreditOffer helpers, role slugs.
- Still open: bell_ui.py result unreported; KYC reviewer's-own-submission exclusion untested; browser checks (bell, KYC wizard, saved progress); many modified files uncommitted; push blocked by the credential issue.

### 2026-12-07 — Notification Bell: Partner and Credit Items — 50 of 51 passed (fixture fix supplied); Withdrawal Item — SCRIPT SUPPLIED (not yet run or verified)
- Reported (user-run): scripts/bell_partner_credit.py applied; five feed and markup test files: 50 passed / 1 failed / 113 assertions (bell markup tests passed, so bell_ui.py's tests pass). The one failure is a test fixture: the repayment insert omitted paid_at, which has a default in MySQL but not in the SQLite test database. No application bug.
- Inspected (user-run): staff_payout_accounts schema; WithdrawalManagementTest fixtures (a withdrawal needs a payout account row); StaffWithdrawal helpers.
- scripts/bell_withdrawals.py: fixes the repayment fixture; adds withdrawals-waiting for holders of earnings.withdrawals.manage (requested = to approve, approved = to pay; own withdrawals excluded; links earnings.withdrawals.index); NotificationFeedWithdrawalTest (6 tests). Expect 57 passed across the feed and markup test files. Results pending.
- Bell feed items now built (pending tests above): open day, close day, remit funds (owed amount), confirm remittances, stock audits due, KYC waiting for review, new leads, debts due, credits due, partner terms, partner KYC, partners without approved KYC, withdrawals waiting.
- Still open: KYC reviewer's-own-submission exclusion untested; browser checks (bell at phone width and failure state, KYC wizard, saved progress); many modified files uncommitted; push blocked by the credential issue.

### 2026-12-07 — KYC Approve Button Fix and Deposit Bell Item — SCRIPT SUPPLIED (not yet verified)
- Cause: the ID document opens in a new tab so the review page never reloaded; seenId stayed false and Approve stayed disabled. Server rule unchanged (both views required).
- Added resources/js/arbitrage/kyc-review.js (imported in app.js), data hooks on show.blade.php; admin granted arbitrage.deposits.confirm (user chose option B). Backups *.kycjs.bak.
- Pending: build, browser check, RbacTest, bell deposit item (feed lines 17-72 requested).

### 2026-12-07 — KYC Approve Enabling and Deposit Bell Item — SCRIPT 1 PARTIAL; SCRIPT 2 SUPPLIED (not verified)
- Script 1 aborted at the app.js step (my regex bug); view hooks and kyc-review.js were written, app.js import and seeder were not.
- Script 2: imports kyc-review.js, grants arbitrage.deposits.confirm to admin (option B), adds NotificationFeed::depositItems (pending, excludes own/submitted, links arbitrage.deposits.index). Backups *.kycjs2.bak, *.deposit.bak.
- Pending: results, deposit feed tests (need arbitrage_deposits columns), static KYC hook test, browser check.

### 2026-12-07 — KYC Form: Upload Preview, Sample Placeholders, Relationship Select — SCRIPT SUPPLIED (not yet verified)
- Added partials/upload.blade.php (inline SVG sample, checklist, local preview, size/type error, choose-different), resources/js/arbitrage/kyc-preview.js (object URLs revoked, nothing stored), config arbitrage.kyc.relationships (14 options), server rule Rule::in, relationship select in step 4. Tests posting 'Sibling' through the action changed to 'Brother'. ArbitrageKycUploadPreviewTest (2 static). Backups *.kycup.bak.
- Pending: run results, wizard render test compatibility, browser check, own sample images (optional).

### 2026-12-07 — Partner page redesign: REJECTED by user (former design preferred)
- Unit 1 layout (max-w-5xl, two-column cards, collapsed note) not accepted. Restore from show.blade.php.layout1.bak if it was applied. Unit 2 cancelled. No change to strings, routes or gates.

### 2026-12-08 — Arbitrage Public Interest Form and Prospect Conversion — DESIGN PRESENTED (awaiting CONTINUE)
- Requested: public arbitrage marketing page on layouts.public with an interest form (full legal name, email, WhatsApp); super-admin gets a feed item; super-admin-only Convert (creates the account through the normal staff process with the arbitrage-partner role) or Reject; no duplicate email, WhatsApp or full name.
- Proposed: arbitrage_prospects with normalized unique keys checked against users and all prospects (rejected included); generic duplicate error; permission arbitrage.prospects.manage for super-admin only; transactional convert with a locked row and re-check; reason on reject; throttle and honeypot.
- Risks: duplicate full names can block genuine people; public marketing of an investment scheme needs lawyer-approved copy with no return figures.
- Earlier today: notification feed remittance item confirmed working (all three reviewer roles hold the permission; own submissions are excluded); ARBITRAGE_AUTO_REINVEST_ENABLED=true set in .env, config cleared.
- Status: DESIGN ONLY. No code changed.

### 2026-12-08 — Arbitrage Prospects Step 1: Schema, Model — VERIFIED (test level)
- Migration 2026_12_08_100000 ran on dev MySQL (5s). `php artisan test tests/Feature/Arbitrage/ArbitrageProspectSchemaTest.php` (user-run): 5 passed / 6 assertions. Name is not unique by user decision; email and WhatsApp keys are unique.
- First attempt failed because the script was pasted into bash; it was saved with a quoted heredoc instead and wrote all three files.
- Next: Step 2, SubmitArbitrageInterest with duplicate checks against users and prospects (awaiting evidence output).

### 2026-12-08 — Arbitrage Prospects Step 2: SubmitArbitrageInterest — SCRIPT SUPPLIED (not yet run or verified)
- Added SubmitArbitrageInterest (name trimmed and whitespace-collapsed, not unique; email lowercased; WhatsApp normalized with WhatsAppNumber to digits, 8-15 digits; duplicates checked against users [email, phone with and without +] and all prospects including rejected; one generic duplicate message; unique-key race mapped to the same error). taken() is reusable for Convert (Step 5). SubmitArbitrageInterestTest (8). Results pending.
- Schema read: users.phone varchar(20) E.164; users.email unique.
- Next: Step 3, public page on layouts.public, form, route with throttle and honeypot.

### 2026-12-08 — Arbitrage Prospects Step 2 VERIFIED; Step 3a: Public Submit Endpoint — SCRIPT SUPPLIED (not yet run or verified)
- Step 2 (user-run): SubmitArbitrageInterestTest 8 passed / 24 assertions.
- Step 3a: PublicArbitrageInterestController::store, route POST /arbitrage/interest (arbitrage.interest.store, throttle 5/min), honeypot field `website` (filled = fake success, nothing stored), PublicArbitrageInterestHttpTest (5). routes/web.php backup /tmp/web.php.prospect3a.bak. Results pending.
- Not built: the public page and form script (3b), permission, convert/reject, feed item.

### 2026-12-08 — Arbitrage Prospects Steps 2 and 3a VERIFIED; Step 3b: Public Page and Form — SCRIPT SUPPLIED (not yet run or verified)
- `php artisan test` SubmitArbitrageInterestTest + PublicArbitrageInterestHttpTest (user-run): 13 passed / 45 assertions after the single-validator fix (all field errors now return together).
- Step 3b: route GET /arbitrage (arbitrage.interest), view arbitrage-interest.blade.php on layouts.public, resources/js/arbitrage-interest.js (jQuery $.ajax, shows per-field errors, 429 and failure messages) imported in app.js, honeypot field `website`, PublicArbitrageInterestPageTest (3). Backups /tmp/web.php.prospect3b.bak, /tmp/app.js.prospect3b.bak. Results pending.
- Copy is DRAFT with no return figures or guarantee wording; lawyer approval required before the page is linked or made public. Page is not linked from navigation.
- Not built: permission, Convert/Reject, review screen, feed item (Steps 4-6).

### 2026-12-08 — Arbitrage Prospects Step 4: Permission and Policy — SCRIPT SUPPLIED (not yet run or verified)
- Added permission arbitrage.prospects.manage (definition only, no role grant, so super-admin only via automatic grant), ArbitrageProspectPolicy (viewAny, convert, reject; the last two only for status new; active user required), RbacTest list entry, ArbitrageProspectPolicyTest (5). Backups /tmp/*.prospect4.bak. Results pending.
- Deploy: run RbacSeeder on every environment.
- Next: Step 5, Convert and Reject actions reusing staff creation (needs StaffController lines 130-165, SyncArbitragePartnerRole, StaffOnboardingToken).

### 2026-12-08 — Arbitrage Prospects Step 4 VERIFIED; Step 5: Convert and Reject — SCRIPT SUPPLIED (not yet run or verified)
- Step 4 (user-run): RbacTest + ArbitrageProspectPolicyTest 20 passed / 181 assertions. arbitrage.prospects.manage is held by super-admin only (no role grant).
- Step 5: ConvertArbitrageProspect (locked prospect, policy re-check, duplicate re-check against users and other prospects, inactive user with random password and phone +<key>, arbitrage-partner role through SyncArbitragePartnerRole, 24h onboarding token, email queued and WhatsApp dispatched after commit with failures logged only) and RejectArbitrageProspect (reason 10-500, credentials stay blocked). ConvertRejectArbitrageProspectTest (8). The WhatsApp job namespace is read from StaffController by the script. Results pending.
- Next: Step 6, routes, review screen (Convert, Reject dialog), feed item for super-admin, sidebar link.

### 2026-12-08 — Arbitrage Prospects Step 5 VERIFIED; Step 6a: Review Screen — SCRIPT SUPPLIED (not yet run or verified)
- Step 5 (user-run): ConvertRejectArbitrageProspectTest 8 passed / 37 assertions.
- Step 6a: ArbitrageProspectController (index, convert, reject), routes arbitrage.prospects.* under /arbitrage/prospects (auth + active), view arbitrage/prospects/index (pending list, Create arbitrage account button with spinner, Reject dialog with reason, decided list), sidebar "Interest Requests" gated by ArbitrageProspectPolicy viewAny, ArbitrageProspectHttpTest (5). Backups /tmp/web.php.prospect6a.bak, /tmp/nav-links.prospect6a.bak. Results pending.
- Not built: bell feed item for super-admin (6b), browser verification, linking /arbitrage from the public navigation (held for lawyer approval of copy).

### 2026-12-08 — Arbitrage Prospects Step 6a VERIFIED; Step 6b: Feed Item — SCRIPT SUPPLIED (not yet run or verified)
- Step 6a (user-run): ArbitrageProspectHttpTest 5 passed / 24 assertions; view:cache clean.
- Step 6b: NotificationFeed item "arbitrage-prospects" for holders of arbitrage.prospects.manage (super-admin only), counting status new, linking to arbitrage.prospects.index; NotificationFeedProspectTest (3). Backup /tmp/NotificationFeed.php.prospect6b.bak. Results pending.
- Remaining: browser verification of /arbitrage, form, queue, convert, reject and the bell; lawyer approval of the page copy before linking it from the public navigation; full Arbitrage folder run; commit.

### 2026-12-08 — Arbitrage Prospects Step 6b VERIFIED; unrelated test leak found
- `php artisan test` (user-run): NotificationFeedRulesTest + NotificationFeedProspectTest 19 passed / 33 assertions (stale remit-link assertion fixed). Arbitrage folder: 495 passed / 1 failed / 1796 assertions.
- Failure: ArbitrageAutoReinvestSchemaTest "off by default everywhere", most likely because .env now has ARBITRAGE_AUTO_REINVEST_ENABLED=true (inferred). Fix: pin the flag false in phpunit.xml (backup /tmp/phpunit.xml.autoreinvest.bak); result pending.
- Remaining: browser walk-through (steps 1-6 above), lawyer approval of /arbitrage copy before linking publicly, full suite, commit.

### 2026-12-08 — Arbitrage Page: Login Button — SCRIPT SUPPLIED (not yet run or verified)
- Requested: login button on /arbitrage for existing partners, and public navigation fixed (link to the page).
- Login button: hero button "Already a partner? Log in" plus a note in the form card, both route('login'); ArbitrageInterestLoginLinkTest (1). Backup /tmp/arbitrage-interest.blade.php.login.bak. Results pending.
- Navigation: not changed; awaiting the layouts/public.blade.php header and mobile menu markup.
- Risk: the page copy is unapproved by the lawyer; linking it from the navigation makes it public.
- Commit held until the navigation change is in.
### 2026-12-08 — Arbitrage Interest: Super-admin Visibility and Feed — INSPECTION REQUESTED
- Requested: super-admin sees all submitted interest; new interest appears in the notification feed.
- Log shows both already built: Step 6a review screen (pending and decided lists, sidebar "Interest Requests", arbitrage.prospects.manage, super-admin only) and Step 6b feed item (status new, super-admin only), both verified at test level. Code not seen, so whether "all" is satisfied (the decided list may be capped) is unconfirmed.
- Planned if confirmed: one list with All/New/Converted/Rejected tabs, search, pagination, decision details; optional newest-name line in the bell item; tests.
- Status: no code changed.

### 2026-12-08 — Arbitrage Interest: All Requests, Search, Bell Name — VERIFIED (user-reported); Partner Onboarding Email — DESIGN PRESENTED
- User reports the interest screen and bell are working after scripts/prospects_all_and_bell.py. Test output was not pasted, so no totals are recorded; new tests for search, tabs, pagination and the "Latest:" line are still unwritten.
- Requested: the onboarding email for converted arbitrage partners should differ from the normal staff one and include the initial roles or permissions the account received on creation.
- Proposed: separate partner mailable and view on the arbitrage email layout (welcome, same 24-hour set-password link, next steps terms then identity verification then deposit, access given, no return or guarantee wording), sent by ConvertArbitrageProspect instead of the staff mail; partner variant of the password page if it says "staff"; WhatsApp skipped for partners until a partner template is approved (config key).
- Decisions pending: meaning of "initial roles or permission" (list the Arbitrage Partner role and access in the email, vs grant extra access); WhatsApp default.
- Status: DESIGN ONLY. No code changed. Files requested.

### 2026-12-08 — Arbitrage Partner Onboarding Email — SCRIPT SUPPLIED (not yet run or verified)
- Read (user-run): ConvertArbitrageProspect (sent StaffOnboardingInvitation and dispatched the staff onboarding WhatsApp job), the staff mailable, the arbitrage email layout (pool-share-credited), the password page (still "Staff account"), the first 70 lines of ConvertRejectArbitrageProspectTest. The user did not answer the two open questions, so defaults were applied: "initial roles or permission" = the email states the role and access the account holds; WhatsApp off for converted partners.
- scripts/partner_welcome_email.py: new ArbitragePartnerWelcome mailable (queued, rate-limited) and view emails/arbitrage/partner-welcome (welcome, same 24-hour set-password link, role and access built from the permissions the account really holds via a slug-to-description map, next steps terms then identity verification then first deposit, no "staff" wording, no return or guarantee wording); ConvertArbitrageProspect now sends it instead of the staff mail and only dispatches the WhatsApp job when config arbitrage.prospects.whatsapp_onboarding (env ARBITRAGE_PROSPECT_WHATSAPP, default false) is true; ArbitragePartnerWelcomeTest (7 tests). Backups /tmp/*.welcome.bak. Results pending.
- Expected: ConvertRejectArbitrageProspectTest assertions about the old mailable and WhatsApp will fail until updated (grep output requested).
- Not done: partner wording on the password page (controller and route requested); partner WhatsApp template (Meta approval).
- Open: earlier unreported items (login-button script, public navigation script, bell_withdrawals.py, phpunit.xml pin); new interest-list tests unwritten; browser checks; commit grouping; push blocked by the credential issue.

### 2026-12-08 — Arbitrage Partner Onboarding Email — 13 of 15 passed; Partner Password Page — SCRIPT SUPPLIED (not yet run or verified)
- Reported (user-run): scripts/partner_welcome_email.py applied; lint and view:cache clean; ArbitragePartnerWelcomeTest + ConvertRejectArbitrageProspectTest 13 passed / 2 failed / 56 assertions.
- Failures: (1) my new "no promises" test checked the raw HTML for "%", which matches width="100%" attributes (test defect; now checks visible text for a number followed by %); (2) ConvertRejectArbitrageProspectTest line 80 asserted the staff mail was queued (expected: conversion now sends ArbitragePartnerWelcome). That file's later assertions (possibly the WhatsApp dispatch) are unseen.
- Read (user-run): StaffOnboardingController (show passes only token and email) and routes staff.onboarding.show/store.
- scripts/partner_onboarding_page.py: show() passes isPartner (account holds the arbitrage-partner role); the page's tab title, badge and heading switch to partner wording ("Set up your partner account", "Arbitrage partner account"); staff keep "staff" wording; the script lists any remaining "staff" lines in the view (only the first 80 lines were seen); PartnerOnboardingPageTest (3 tests); welcome test percent fix. Backups /tmp/*.partnerpage.bak. Results pending (expect 10 in the two new test files).
- Pending: update ConvertRejectArbitrageProspectTest (lines 70-120 and a grep requested); browser check of the email and password page.
- Open: partner WhatsApp template (Meta approval; skipped by default via ARBITRAGE_PROSPECT_WHATSAPP); earlier unreported items (login-button script, public navigation script, bell_withdrawals.py, phpunit.xml pin); new interest-list tests unwritten; browser checks; commit grouping; push blocked by the credential issue.


### 2026-12-10 — Bell: Audit-Due Reminder for Store Staff — VERIFIED (test level)
- NotificationFeed gains item `store-audits` for active coordinators and assistants of an active store: count only (audits stay blind), links to my-store.audits, cached 5 minutes per store. Auditors (stock.audit) keep `stock-audits`, which excludes their own store, so the items never overlap. Page access needed no change (StockAuditPolicy::view already admits any active store staff; sidebar "Audits" link already existed).
- Rule confirmed by user: plain store staff see only their own store's audit reminder; admin, super-admin and audit staff also see the other stores.
- `php artisan test tests/Feature/NotificationFeedRulesTest.php` (user-run): 24 passed / 40 assertions. Earlier run with NotificationFeedTest and StockAuditPageTest: 39 passed / 82 assertions.
- Not verified: browser check; `git diff --check`. Commit pending (stage by name).

### 2026-12-10 — Profile Page and Profile Picture — DESIGN (defaults applied; user did not answer the three decisions)
- Scope: "My Profile" page for any active user (name, email, phone, status, roles, permissions grouped and read-only); upload, replace and remove a profile picture; shared avatar component replacing the first-letter circle in the app layout (layouts/app.blade.php line 246). Editing name, email or password is out of scope (Fortify endpoints exist, no screens).
- Defaults applied: users see only their own picture (everyone else keeps the letter circle); staff list and detail pages keep letter circles (staff/index.blade.php lines 132 and 223, staff/show.blade.php line 22); menu wording "My Profile".
- Design: nullable users.profile_photo_path; private disk (storage/app/private), UUID name, no public URL; owner-only streaming route with private cache headers; JPG/PNG/WebP up to 2 MB, re-encoded with GD (EXIF stripped, capped about 512 px); old file deleted on replace, remove or failed save; upload throttled. Roles and permissions come from the roles relation, the same source as hasPermission(). Not mass-assignable (set by the action only).
- Environment: GD and fileinfo present; users columns confirmed; no profile routes or views exist yet.
- Status: DESIGN ONLY. Migration written next.
### 2026-12-10 — Profile Picture Step 1: Migration — VERIFIED (ran on dev MySQL)
- Migration 2026_12_10_100000_add_profile_photo_path_to_users_table added nullable users.profile_photo_path (string 255, after phone); `php artisan migrate` printed DONE (user-run). Not mass-assignable; nothing reads it yet, so no behaviour has changed.
- Read (user-run): layout letter circle is the `oy-avatar oy-avatar-round` div in layouts/app.blade.php (~line 243); User::roles() is a belongsToMany and hasPermission() goes through roles.permissions (Permission has `slug`); upload routes use `throttle:N,1`.
- Log housekeeping: a duplicated block of the two 2026-12-10 entries was removed (backup /tmp/PRODUCTION_LOG.md.dedupe.bak); no earlier entry was touched.
- Not built: photo action, owner-only stream route, avatar component, profile page, tests.
- Deploy: run migrate on every environment.

### 2026-12-10 — Profile Picture Step 2: UpdateProfilePhoto Action — VERIFIED (test level)
- Added app/Actions/Profile/UpdateProfilePhoto (set, remove) and User::profilePhotoUrl() (points at route profile.photo, not yet defined; nothing calls it yet). Image is validated by decoding (JPG, PNG, WebP only), scaled to at most 512 px and re-encoded as PNG (strips EXIF), stored on the private local disk as profile-photos/<uuid>.png. The old file is deleted only after the new one is saved; a failed save removes the new file. Inactive users and files over 2 MB are refused. Column is not mass-assignable.
- `php artisan test tests/Feature/Profile/UpdateProfilePhotoTest.php` (user-run): 9 passed / 16 assertions.
- Not built: owner-only stream route, x-ui.avatar component, profile page, layout wiring, HTTP tests. Not verified: browser. Backup /tmp/User.php.profile2.bak.

### 2026-12-10 — Profile Picture Step 3: Route, Page, Avatar, Layout — VERIFIED (test level)
- Added ProfileController (show, photo, update, destroy), routes profile.show / profile.photo (owner-only stream, private cache, throttle 120/min) / profile.photo.update and .destroy (throttle 10/min), x-ui.avatar component (own picture only; everyone else sees the letter circle), profile/show view (identity, roles, permissions grouped by area, read-only), topbar avatar in layouts/app.blade.php now uses the component, "My Profile" added to the My Account sidebar group. Backups /tmp/*.profile3.bak.
- `php artisan test tests/Feature/Profile` (user-run): 15 passed / 41 assertions (UpdateProfilePhotoTest 9, ProfilePageTest 6).
- Not verified: browser, phone width. Staff list and detail pages keep letter circles by decision.
- Next (user request): redesign the page: one camera icon on the picture, automatic upload on file selection (no upload button), roles listed with the permission explanation collapsed.

### 2026-12-10 — Profile Page Redesign — IMPLEMENTED; test result below
- Banner header with the avatar overlapping it; one camera icon on the picture opens the file chooser and selecting a file submits the form automatically (no upload button; client-side type and 2 MB check, spinner overlay); "Remove picture" link only when a picture exists. Roles shown as chips with a permission count. Backup /tmp/profile-show.redesign.bak.
- `php artisan test tests/Feature/Profile` after the redesign: result pending (user-run).
- User feedback: permissions must collapse per area, not as one block (next change).
- Not verified: browser (badge placement, auto-upload, phone width).

### 2026-12-10 — Profile Page: Permissions Collapse Per Area — VERIFIED (test level)
- The single outer "View what these roles allow" block was replaced by one collapsed <details> row per permission area (for example Arbitrage, Stores), each showing the area name and a permission count, closed by default; opening a row lists that area's permission descriptions. Backup /tmp/profile-show.perarea.bak.
- `php artisan view:cache` clean; `php artisan test tests/Feature/Profile` (user-run): 15 passed / 41 assertions (UpdateProfilePhotoTest 9, ProfilePageTest 6). The redesign step itself (camera icon, auto-upload, roles chips) passed the same run.
- Not verified: browser (camera badge, auto-upload, collapse behaviour, phone width). The terminal echo of the edit script was garbled; file contents are confirmed by a grep check (see next entry if it differs).
- Uncommitted: profile work (migration, action, controller, component, view, routes, layout, nav, tests) and the bell audit change. Stage by name.

### 2026-12-10 — Profile Page and Picture — COMMITTED (6ef2592)
- Commit 6ef2592 on wip/coordinator-check-offers (11 files, 518 insertions): migration add_profile_photo_path_to_users_table, UpdateProfilePhoto, ProfileController, x-ui.avatar, profile/show view, topbar avatar and "My Profile" sidebar link, profile routes (only the profile hunk of routes/web.php staged via git add -p), tests/Feature/Profile.
- Verified earlier: tests/Feature/Profile 15 passed / 41 assertions; view check confirmed one per-area <details> loop, no old outer wrapper, no stray shell text.
- Also committed here: nothing from the bell audit change. NotificationFeed.php and NotificationFeedRulesTest.php (store-audits reminder, 24 passed / 40 assertions) are still uncommitted.
- Not verified: browser (camera badge, auto-upload, per-area collapses, phone width). Branch is unpushed (credential issue). Deploy: run migrate.

### 2026-12-10 — Arbitrage Net Profit: Expense Exclusions Confirmed — VERIFIED (test level)
- Finding (code read): StoreDashboardMetrics::expenses() computes operating expenses as total minus goods_purchase minus debt_repayment; StoreNetProfit, and therefore the arbitrage preview and finalization, uses only that operating figure. Dev data: goods purchase 75,600 excluded; transportation 2,500 and staff expenses 1,500 counted (operating 4,000). No application change was needed.
- Added tests/Feature/Arbitrage/ArbitrageExpenseExclusionTest.php (3 tests): goods purchases and debt repayments excluded while running costs count; every ordinary category (including `other`) counts; goods and debt spending alone never turns a profit into a loss.
- `php artisan test tests/Feature/Arbitrage tests/Feature/Stores --filter="Parity|Expense|Dashboard"` (user-run): 41 passed / 180 assertions. The new file's own line was not seen separately.
- Limitation: exclusion works by category only. A debt payment recorded as `other` or another ordinary category still counts as a cost. `other` deliberately keeps counting.
- Open: shared exclusion list (StoreExpense threshold list and dashboard list are separate, matching); finance review or UI prompt for mis-categorised debt payments; the revised pool rule (15% after overdue debts) is not live because the effective date is unset.
- Parked: Stock Audit Redo Unit 2 (scripts/stock_audit_redo2.py not confirmed run; redo tests unwritten).

### 2026-12-10 — Shared Non-Operating Expense List — VERIFIED (test level)
- Added StoreExpense::NON_OPERATING_CATEGORIES (goods_purchase, debt_repayment). THRESHOLD_EXCLUDED_CATEGORIES now points at it. StoreDashboardMetrics::expenses() computes `operating` as total minus the non-operating total; the separate goods and debt figures are still reported. No change in any calculated figure.
- Tests (user-run): StoreExpenseCategoriesTest 4 passed / 8 assertions; `php artisan test tests/Feature/Arbitrage tests/Feature/Stores --filter="Parity|Expense|Dashboard|Pool"` 177 passed / 675 assertions / 0 failed. Dashboard diff limited to expenses(). git diff --check printed nothing.
- Limitation unchanged: exclusion is by category only; a debt payment recorded as `other` still counts as a running cost.

### 2026-12-10 — Stock Audit Redo (48 hours) — IN USE (user-reported)
- Unit 1 verified earlier: migration 2026_12_10_100000 (redoes_audit_id, redo_reason, unique and foreign keys), StockAudit::current() scope and redo helpers, StockAuditPolicy::redo, RedoStockAudit, config stores.audit_redo_hours (default 48). Audit folder: 80 passed / 258 assertions.
- Unit 2 (route, history Redo button and blind dialog, current() on the 30-day counts, overview and item panel): user reports it works. No test output seen.
- Not done: RedoStockAuditTest (needs the fixture helpers from RecordStockAuditTest and StockAuditPageTest); browser check at phone width; decision on hiding the expected quantity while a row is still redoable.
- Uncommitted. Push blocked by the credential issue.
- Correction (2026-12-10): the "Uncommitted" note on the Stock Audit Redo entry above was wrong. git status showed no audit files pending, so the redo work was already committed (inferred from git status; commit hash not seen).

### 2026-12-12 — RECONCILIATION: unlogged work found; commit grouping
- Present in code, previously unlogged: DisposeReturnedStock with ReturnedStockDisposalTest, SaleDisposeHttpTest and SaleDisposeWiringTest; returns wiring tests (quick return form, figures, list and position, money figures); store expense editing (EditStoreExpense, store_expense_edits). Results for these were seen only inside the earlier `--filter=Return` run (112 passed / 432 assertions).
- Commit plan: A store day fixes and expenses, B returns, C PDF reports, D reserve/remittance modal/bell/dialogs, E arbitrage expense breakdown. Mixed files (routes/web.php, StoreSalesController, config/stores.php, app.js, sales views) split with git add -p.

#### Remaining steps
1. Run the commits, then the sharded full suite on the final tree (shows nothing is missing from a commit).
2. C4 browser check of the three PDFs; return UI; stores page open/close layout; remittance modal; reserve default account; spinners.
3. Accountability-balanced-after-return test; real bell test with a finance user.
4. Push (credential issue still open).

### 2026-12-12 — PDF Range Picker and Single-Sale Statement — IMPLEMENTED (tests pending)
- Sales report PDF and outstanding PDF buttons now open a From/To dialog (partials/pdf-range, plain showModal, no JS file); outstanding also has an "All dates" link. Both dates are required (validatedSalesFilters). The dashboard PDF already follows its From/To fields.
- New StoreSaleStatement, route stores.sales.sale.pdf (/stores/{store}/sales/{sale}/pdf, numeric), StoreSalesController::salePdf (store access check; a sale of another store is 404), view stores/sales/pdf/sale (customer, items, payments, returns, balance; no cost or profit). StoreSaleStatementTest (4) written; results pending.
- Not built: the per-sale "Download PDF" button on each outstanding row (results partial not yet seen).

#### Remaining steps
1. Add the per-sale button on outstanding rows and the sale detail, once resources/views/stores/sales/partials/results.blade.php lines are seen.
2. Commit groups A-E (pending), sharded full suite on the final tree, C4 browser check of the PDFs and range dialogs.
### 2026-12-12 — PDF Range Picker and Single-Sale Statement — VERIFIED (partial)
- scripts/pdf_range_and_sale.py applied; lint and view:cache clean. StoreSalesReportTest + OutstandingSalesPdfTest: 12 passed / 53 assertions (user-run).
- StoreSaleStatementTest (4): result not yet seen. Per-sale "Download PDF" button not built; results partial inspected (cards 94-205, rows 227-340, dialog 341+).
- Next: confirm statement tests, add the per-sale button, commit groups A-E, sharded full suite, C4 browser check.
### 2026-12-12 — Stale test confirmed: OutstandingSalesReportDataTest line 118
- grep (user-run): "Download PDF" appears at index.blade.php:151 (outstanding trigger button) and partials/pdf-range.blade.php:23 (dialog submit). Both come from pdf_range_and_sale.py, so the index page now always contains the text.
- Test predates the range dialogs; it must assert the outstanding dialog and its filter carry-over instead of label text. No application defect.
- Next: read pdf-range partial and index lines 140-156, rewrite the test, rerun Stores sales filter; then browser check, commit groups A-E, sharded full suite.
### 2026-12-12 — Logo on generated PDFs — SCRIPT SUPPLIED (not yet run or verified)
- Logo public/images/oneyard/oneyard_logo.png is 2017x780 / 408 KB, so PdfBranding::logoDataUri() downsizes it with GD to 240 px wide, embeds it as a base64 PNG and returns null if the file is missing.
- Shared partial pdf/partials/letterhead included after <body> in four views: stores/sales/pdf/{sale,sales,outstanding} and stores/pdf/dashboard (dashboard header not inspected; existing titles untouched).
- PdfLogoTest (3). Backups /tmp/*.logo.bak. Results pending.
- Not covered: visual check of the four PDFs.
### 2026-12-12 — Logo on generated PDFs — VERIFIED (test level)
- scripts/pdf_logo.py applied (user-run): PdfBranding lint clean, view:cache clean. PdfLogoTest 3 passed (embedded PNG at most 240 px wide, missing logo returns null, all four PDF views include the letterhead). Stores PDF, statement, report and dashboard PDF tests pass with the letterhead (41 passed / 178 assertions).
- One failure: OutstandingSalesReportDataTest line 118, the stale "Download PDF" assertion (not caused by the logo). Fix script supplied (assert dialog ids); result pending.
- Not verified: visual check of the four PDFs; dashboard PDF header untouched and unseen.
- Next: apply the test fix, browser check, commit groups A-E, sharded full suite.

### 2026-12-12 — Locked PDFs and Dashboard Charts — IMPLEMENTED (tests pending)
- All four PDF downloads (outstanding, sales report, single sale, dashboard) are now POST routes behind a confirmation modal that asks for a password twice (min 6, max 64) and encrypts the PDF with dompdf (user password = entered, owner password random, print only). New App\Support\Pdf\LockedPdf (reject: validates, redirects without flashing input, reopens the dialog; download: renders, encrypts, no-store headers). The password is never in a URL, flashed or stored. GET links return 405. Outstanding dates are now optional (empty = all dates).
- pdf-range partial rewritten into the shared lock dialog (range optional, hidden fields, errors, reopen on error). Dashboard button opens pdf-lock-dashboard, the dialog is included before the last @endsection (outside the Apply form).
- Dashboard PDF charts drawn server-side as SVG (SvgChart, DashboardPdfCharts): daily revenue vs collections, payment methods, unpaid by age, expenses by category, top items; margin by unit for admins only. dompdf cannot run Chart.js.
- Earlier PDF tests rewritten from GET to POST with a password; LockedPdfTest (5) added. Results pending.
- Known: if a date filter fails validation the password can be flashed with old input (filters are validated after the password); the dashboard dialog position and chart appearance are unchecked in the browser.

#### Remaining steps
1. Paste the test tail; fix any failures (a stale assertion in an older PDF test is likely).
2. Per-sale "Download PDF" button on outstanding rows and the sale view (needs results.blade.php lines) opening a lock dialog with showRange false.
3. Browser check: modal opens, wrong confirmation shows the error and reopens, the downloaded PDF asks for the password, charts render, phone width.
4. Commit groups A-E, sharded full suite.

### 2026-12-12 — Locked PDFs: fixes and per-sale button — IMPLEMENTED (tests pending)
- Locked-PDF script applied (user-run): four PDF routes are POST; lint and view:cache clean. Run: 18 passed / 4 failed. Cause of three of them and the dashboard download: SvgChart::horizontal spread an associative array into max() (named-parameter error); fixed with array_values. The fourth, StoreDashboardPdfExtrasTest, asserted the old "Download PDF" text; the button is now an icon labelled "Download dashboard PDF" (test updated).
- Per-sale PDF: the desktop row anchor was a GET link and would 405; replaced by an icon button opening pdf-lock-sale-{id}, with the same button in the sale details header; dialogs are included in the sale details loop outside the table. SalePdfLockButtonTest written; results pending.

#### Remaining steps
1. Confirm tests pass, especially every_pdf_is_encrypted (dompdf setEncryption after render is unverified).
2. Browser check: lock dialogs open, mismatch reopens with error, downloaded PDF asks for the password, charts render, phone width.
3. Commit groups A-E; sharded full suite; push credential issue.

### 2026-12-12 — Locked PDFs VERIFIED (test level)
- SvgChart bug fixed (associative array spread into max()). `LockedPdfTest` + `StoreDashboardPdfTest` (user-run): 8 passed / 95 assertions. Includes: every PDF (outstanding, sales report, single sale, dashboard) is encrypted (/Encrypt present); missing, short or mismatched password refused without keeping it; old GET links return 405; charts drawn; dashboard download works.
- Not done: per-sale lock button. The sale-PDF GET anchor appears 3 times in results.blade.php (desktop row plus two others) and each still 405s. Script aborted without writing.
- Not verified: browser (dialogs, downloaded PDF asks for a password, charts look right, phone width).

#### Remaining steps
1. Replace the three GET sale-PDF anchors with lock-dialog icon buttons; add pdf-lock-sale-{id} dialogs to the sale details loop; SalePdfLockButtonTest.
2. Browser check; commit groups A-E; sharded full suite; push credential issue.

### 2026-12-12 — Per-sale locked PDF button — IMPLEMENTED (tests pending)
- The three GET sale-PDF anchors in results.blade.php (mobile card line ~196, desktop row ~326, sale details ~489) became icon buttons opening pdf-lock-sale-{id}; the lock dialog is included once per sale in the sale details loop (outside the table). SalePdfLockButtonTest written; results pending.

#### Remaining steps
1. Confirm tests; browser check (dialogs open on phone and desktop, mismatch reopens with error, PDF asks for the password, charts render).
2. Commit groups A-E; sharded full suite; push credential issue.

### 2026-12-12 — Sales page icon layout — IMPLEMENTED (tests pending)
- Hero: both PDF icons and Record sale now share one non-wrapping flex row (data-sales-actions); icons min-h-12 w-12 to match the button. Mobile card: PDF icon and "View details / payment" share a row (data-sale-card-actions). Desktop row: icon spaced beside the status badge. Layout classes and wrappers only. SalesIconLayoutTest (2, source-level) written; results pending.
- The sale details dialog keeps its icon in its own right-aligned row above Payment history (not moved).

#### Remaining steps
1. Browser check at 360 px and desktop: hero row, card row, desktop row, details dialog; confirm lock dialogs still open.
2. Commit groups A-E; sharded full suite; push credential issue.

### 2026-12-12 - Store Page: Closed-Day Reconciliation Moved Under Balances - APPLIED (results pending)
- Finding: the "End-of-day reconciliation" section on stores.show was only the closed-day summary (closing cash, closing bank, closed by), not the StoreCashMetrics reconciliation.
- Script: removed that section (old position after stock operations) and inserted a compact card directly under the opening balances and "Opened by" line in the balances section, with a "Day closed" success badge, wallet and building icons, a clock line for who closed it and when (Lagos time), id end-of-day-reconciliation. Same canOperateStock and closed-day conditions; no forms, dialogs or routes changed. Backup /tmp/show.blade.php.s1.bak.
- Results of view:cache and the store-page tests not yet reported.
- Remaining steps:
  S1-verify. Record test result; S2. Browser check at phone width.
  B2. Return dialog in the sale detail dialog. B3. Quick-return form and returns list. B4. Disposal dialog.
  C. PDF reports (needs approval to install barryvdh/laravel-dompdf).
- Design patterns: markup-only refactors keep controller data and ids stable; reuse oy-* classes and x-ui.icon; anchor-checked scripts that back up and lint; log scripts end with rstrip + newline.

### 2026-12-12 - Store Page: Closed-Day Card Moved Under Balances VERIFIED (test level); Compact Badge Strip - APPLIED (results pending)
- S1 (user-run): reconciliation card moved under the opening balances; `php artisan test tests/Feature/Stores --filter="StoreShow|Reopen|LateClose|DailyCash|StoreHttp"` 69 passed / 318 assertions.
- Request: the cards use too much space. Script replaces the two opening cards, the Opened-by paragraph and the closing card with one slim strip: badges for opening cash, opening bank, closing cash, closing bank (or Closing pending), a Day closed badge, and one line for who opened and closed and when (Lagos time). Span checked to contain no form, dialog or button; close-day button and dialog untouched. Backup /tmp/show.blade.php.s3.bak. Test result pending; no browser check yet.
- Remaining steps:
  S3-verify. Record test result; S2. Browser check at phone width.
  B2. Return dialog in the sale detail dialog. B3. Quick-return form and returns list. B4. Disposal dialog.
  C. PDF reports (needs approval to install barryvdh/laravel-dompdf).
- Design patterns: markup-only refactors keep controller data and ids stable; reuse oy-* classes and x-ui.icon; anchor-checked scripts that back up and lint; log scripts end with rstrip + newline.

### 2026-12-12 - Store Page: Badge Strip Test Expectation Updated
- The one failure was StoreDailyCashTest line 257 asserting the old label "Opening cash:" (with colon); the badge strip reads "Opening cash" followed by the amount. The createFundAssignment line in the trace was only the next method. Test changed to assertSee('Opening cash') (test only; backup /tmp/StoreDailyCashTest.php.s3.bak). Re-run result pending.
- Remaining steps:
  S3-verify. Record the re-run; S2. Browser check of the strip at phone width.
  B2. Return dialog in the sale detail dialog. B3. Quick-return form and returns list. B4. Disposal dialog.
  C. PDF reports (needs approval to install barryvdh/laravel-dompdf).
- Design patterns: markup-only refactors keep controller data and ids stable; anchor-checked scripts that back up and lint; log scripts end with rstrip + newline.

### 2026-12-12 - Commit Prepared: PDF Routes Now POST, PDF Lock Files Included
- routes/web.php diff (user-run): only the dashboard, outstanding, report and sale PDF routes changed GET to POST (range dialog submits a form). No returns routes in the diff, so B1 routes were committed earlier. scripts/build-release.sh has 12 unexplained changed lines and is excluded.
- Untracked files added to the commit: app/Support/Pdf/, LockedPdfTest, SalePdfLockButtonTest, SalesIconLayoutTest. Contents not reviewed here; suite was green with them present (1248 + 1198 passed).
- Remaining steps:
  S2. Browser check of the badge strip and PDF dialogs at phone width.
  B2. Return dialog in the sale detail dialog. B3. Quick-return form and returns list. B4. Disposal dialog.
  Push: stored-credential problem may still block it.
- Design patterns: stage by name, exclude scripts/ and .bak; confirm new untracked files are referenced before committing.

### 2026-12-13 - Customer Rewards: CHANGE CONTROL, STEP PLAN AND PHASE 1 FINDINGS
- Decision (user): no customer accounts, login, Google sign-in, OTP or wallet; use the existing system. Supersedes the earlier customer-platform design.
- Reward: store sale of 10,000 naira or more earns free airtime or data. Tiers (naira): 10000-20000 = 200; 20000-30000 = 300; 30000-40000 = 400; 40000-50000 = 400 (as stated, to confirm); 50000+ = 500 cap. Lower bound inclusive. Tiers kept in an admin-editable audited table.
- Flow: staff record the sale against a customer who has a WhatsApp number and consent; reward created pending (unique per sale); after commit a WhatsApp message carries a signed read-only receipt link and a hashed single-use claim link; claim page needs no login; customer picks network and airtime or data; reward is delivered only to the number recorded on the customer; vendor call idempotent; unknown results requeried; failures appear in the bell and admin retries.
- Default rules (to confirm): qualifies when the sale is fully paid, sized on total net of returns; return before claim cancels, after claim flagged for admin; caps 1 per phone per day and 5 per month across all stores (key on normalised phone); link expires in 7 days; staff cannot reward their own phone; cost in a reward ledger, never in daily cash; walk-in sales (no customer record) cannot earn a reward.
- Phase 1 findings (user-run): customers table from migration 2026_11_19_160000, store-owned; Customer has phone and alternate_phone but NO whatsapp number or consent field, so step 2.4 is required. Sale form selects a customer (optional) and links to stores.customers.create; capture of WhatsApp number and consent moves to the customer form. Hook points: RecordStockSale, RecordStockSalePayment (caps applied amount at balance, tips separate), RecordSaleReturn (balance_applied + refundable_amount; net sale INFERRED as total minus these). SendWhatsAppTemplate sends body parameters only (links go in the body). Job pattern: SendOrderApprovedWhatsApp (enabled flag, WhatsAppNumber::normalize, permanent 4xx fails). Permission pattern: RbacSeeder stores.credit.* (lines ~368-373, 669, 865, 886). app/Support/NotificationFeed.php does not exist; real location UNKNOWN. .env.example: WHATSAPP_ENABLED=false, APP_URL localhost.
- Not yet read: RecordStockSale after line 260, RecordSaleReturn after line 200, Customer model and migration contents, StockSale model, stock_sale_returns schema, customer views, NotificationFeed location.
- Steps (tick when done; each step: tests, paste output, log, stop for CONTINUE; all edits by python/cat/grep/sed scripts):
  Phase 0: [ ] 0.1 confirm tiers/caps/basis/expiry/vendor/walk-in rule; [ ] 0.2 commit in-flight PDF and returns work; [ ] 0.3 vendor account, sandbox keys, float; [ ] 0.4 submit Meta utility template; [ ] 0.5 production HTTPS domain; [ ] 0.6 lawyer consent and privacy wording. 0.3-0.6 block go-live only.
  Phase 1: [x] 1.4 sender, job, number helper; [~] 1.1 Customer (table found, files unread); [~] 1.2 RecordStockSale; [~] 1.3 payment and return actions; [ ] 1.5 StockSale model and customer views; [ ] 1.6 NotificationFeed location.
  Phase 2: [ ] 2.1 customer_rewards (unique sale_id); [ ] 2.2 customer_reward_events append-only; [ ] 2.3 reward_tiers plus audit, seeded; [ ] 2.4 whatsapp_number, whatsapp_consent_at, whatsapp_consent_by on customers; [ ] 2.5 models, guards, schema test, MySQL check.
  Phase 3: [ ] 3.1 RewardTierResolver; [ ] 3.2 boundary tests (9999.99, 10000, 19999.99, 20000, 49999.99, 50000, 500000).
  Phase 4: [ ] 4.1 CreateSaleReward (after commit, fail-safe); [ ] 4.2 hook sale and payment; [ ] 4.3 hook return; [ ] 4.4 tests and existing sales suite green.
  Phase 5: [ ] 5.1 WhatsApp number and consent on customer create/edit forms, hint on sale form; [ ] 5.2 tests.
  Phase 6: [ ] 6.1 signed read-only receipt page; [ ] 6.2 tamper and isolation tests.
  Phase 7: [ ] 7.1 SendSaleRewardWhatsApp job; [ ] 7.2 template config and .env.example, flag off; [ ] 7.3 hashed single-use token; [ ] 7.4 tests with faked sender.
  Phase 8: [ ] 8.1 throttled claim page with generic invalid state; [ ] 8.2 masked number, network, airtime or data; [ ] 8.3 locked single-use claim; [ ] 8.4 tests.
  Phase 9: [ ] 9.1 vendor client behind an interface; [ ] 9.2 DeliverReward; [ ] 9.3 requery command; [ ] 9.4 admin retry; [ ] 9.5 tests.
  Phase 10: [ ] 10.1 permissions and RbacTest; [ ] 10.2 list; [ ] 10.3 tier editor with audit; [ ] 10.4 bell item; [ ] 10.5 cost report; [ ] 10.6 tests.
  Phase 11: [ ] 11.1 abuse tests; [ ] 11.2 sharded full suite; [ ] 11.3 no token, phone or key in logs or flash.
  Phase 12: [ ] 12.1 browser walkthrough; [ ] 12.2 template approved and real send; [ ] 12.3 production .env and queue worker; [ ] 12.4 migrate, seeders, caches, float alert.
  Phase 13 (separate): [ ] 13.1 Create order button to wa.me; [ ] 13.2 guest paid bills via Paystack (only if wanted); [ ] 13.3 care chat.
- Incident: the first attempt pasted Python into bash, so nothing was appended; fixed by writing the script to a file with a quoted heredoc.
- Status: PLAN ONLY. No application code changed.

### 2026-12-13 - Customer Rewards: PHASE 1 (inspection) COMPLETE; Phase 2 design presented
- Verified (user-run output): customers table is store-owned (customer_code, name, phone, alternate_phone, email, is_active, soft deletes); no whatsapp or consent field (2.4 confirmed). stock_sales snapshots customer_name/customer_phone. stock_sale_returns has return_value, balance_applied, refundable_amount. Net sale = total_amount minus return_value of linked returns. Unpaid = total - payments - balance_applied, so a return can make a sale fully paid. All three actions (RecordStockSale, RecordStockSalePayment, RecordSaleReturn) run in DB::transaction. NotificationFeed lives at app/Support/Notifications/NotificationFeed.php with NotificationFeedController. Only customer create and index views exist; no edit page.
- Plan changes: 4.1-4.3 merged into one idempotent EvaluateSaleReward called after commit from the three hooks (create, keep or cancel); reward snapshots the phone at creation; caps key on normalised phone across stores; whatsapp_number optional (blank = use phone), consent recorded with actor and time (staff-attested, wording from lawyer); Step 5.1 now includes a customer edit page; use dateTime not timestamp in migrations (MySQL 1067 seen earlier).
- Phase 2 proposed: migration for customer_rewards (unique stock_sale_id, status, snapshots, hashed token, vendor reference), customer_reward_events (append-only), reward_tiers, reward_tier_audits (append-only), and whatsapp_number, whatsapp_consent_at, whatsapp_consent_by on customers; models with append-only guards; idempotent tier seeder command (10000=200, 20000=300, 30000=400, 40000=400, 50000=500; run on every environment; no tiers means no reward); schema and seeder tests.
- Default decisions carried (user did not answer 0.1): 40000-50000 stays 400; qualifies when fully paid on net total; caps 1/day and 5/month per phone; 7-day expiry; vendor VTpass; walk-in sales cannot earn a reward.
- Steps ticked: Phase 1 [x] 1.1 [x] 1.2 [x] 1.3 [x] 1.4 [x] 1.5 [x] 1.6. Next: Phase 2 awaiting approval.
- Status: DESIGN ONLY. No application code changed.

### 2026-12-13 - Customer Rewards: PHASE 2 (schema, models, tier seeder) - SCRIPT SUPPLIED (not yet run or verified)
- Decision: user approved Phase 2 and the six default decisions (tiers incl. 40000-50000 = 400, fully paid on net total, caps 1/day 5/month per phone, 7-day expiry, VTpass, walk-ins excluded).
- Adds migration 2026_12_13_100000 (customers.whatsapp_number, whatsapp_consent_at, whatsapp_consent_by; customer_rewards with unique stock_sale_id, claim_token_hash and vendor_reference; customer_reward_events append-only; reward_tiers with unique min_amount; reward_tier_audits append-only), models CustomerReward, CustomerRewardEvent, RewardTier, RewardTierAudit, command rewards:seed-tiers (idempotent, audited, never overwrites), Customer fillable and cast edit (backup /tmp/Customer.php.rewards2.bak), tests in tests/Feature/Rewards (schema, append-only, seeder).
- Not built: tier resolver, EvaluateSaleReward, hooks, forms, receipt, claim page, vendor. Nothing reads the new tables yet.
- Deploy note: run migrate and rewards:seed-tiers on every environment; with no tiers nothing rewards.
- Steps ticked pending test output: [ ] 2.1 [ ] 2.2 [ ] 2.3 [ ] 2.4 [ ] 2.5. Next: Phase 3 (RewardTierResolver and boundary tests).
- Status: IMPLEMENTED, NOT VERIFIED. Update this entry with test output.

### 2026-12-13 - Customer Rewards: PHASE 2 VERIFIED; PHASE 3 (tier resolver) - SCRIPT SUPPLIED (not yet run or verified)
- Phase 2 verified (user-run): php -l clean on all new files; migration 2026_12_13_100000 ran on dev MySQL (55s); db:table customer_rewards confirmed unique keys (stock_sale_id, claim_token_hash, vendor_reference), restrict foreign keys, compound indexes; rewards:seed-tiers created 5 tiers; tests/Feature/Rewards 11 passed / 40 assertions; existing customer, sale and return tests 16 passed / 52 assertions. Customers' new columns not shown on MySQL (db:table customers pending). Ticked: [x] 2.1 [x] 2.2 [x] 2.3 [x] 2.4 [x] 2.5.
- Phase 3 adds RewardTierResolver (resolve reads active tiers; pick is pure), config/rewards.php (max_reward 500 from REWARDS_MAX_AMOUNT, enforced even if a tier is edited higher), .env.example line, RewardTierResolverTest (12 tests: all boundaries, cap, inactive and zero tiers, truncation not rounding, invalid input, order independence, no writes).
- Rules: lower bound inclusive; extra decimals truncated so they cannot lift a sale into a higher tier; invalid input, no tiers or a zero-reward tier means no reward.
- Not built: EvaluateSaleReward, hooks, forms, receipt, claim page, vendor. Nothing calls the resolver yet.
- Ticked pending test output: [ ] 3.1 [ ] 3.2. Next: Phase 4 (EvaluateSaleReward). Before it I need: the sale form for the customer hint, and a decision on a staff-phone check (the User model has a nullable phone, so it can be enforced).
- Status: Phase 3 IMPLEMENTED, NOT VERIFIED.

### 2026-12-13 - Customer Rewards: PHASE 3 (tier resolver) - VERIFIED (test level)
- User-run: php -l clean; `php artisan test tests/Feature/Rewards` 23 passed / 87 assertions (schema 4, append-only 4, seeder 3, resolver 12). RewardTierResolver and config/rewards.php (max_reward 500, env REWARDS_MAX_AMOUNT) added; .env.example line added.
- Verified rules: lower bound inclusive; boundaries 9999.99 none, 10000 = 200, 19999.99 = 200, 20000 = 300, 30000 = 400, 40000 = 400, 49999.99 = 400, 50000 and above = 500; cap enforced even if a tier is edited higher; inactive and zero-reward tiers ignored; extra decimals truncated; invalid input and no tiers give no reward; resolving writes nothing.
- MySQL: customers.whatsapp_number (varchar 50), whatsapp_consent_at (datetime), whatsapp_consent_by (FK users, set null) confirmed by db:table.
- Ticked: [x] 3.1 [x] 3.2. Phase 2 and 3 files were untracked at this point; commit staged by name (build-release.sh excluded).
- Not built: EvaluateSaleReward, hooks, customer forms, receipt, claim page, vendor. Nothing calls the resolver yet.
- Next: Phase 4 design awaiting approval.

### 2026-12-13 - Customer Rewards: PHASE 4 (reward creation) - SCRIPT SUPPLIED (not yet run or verified)
- Defaults applied (user sent reads without answering): caps 1 per Lagos day and 5 per rolling 30 days per normalised phone across stores, capped sales skipped with an info log; staff-phone block on; evaluation after commit inside try/catch.
- Adds EvaluateSaleReward (idempotent, locked sale, create or lower or cancel or flag, never raises): needs a customer record, active, same store, consent; phone = whatsapp_number or phone, normalised; fully paid (total - payments - balance_applied <= 0); reward sized on net (total - return_value of linked returns); blocked when the phone matches the recording user or any user who took a payment; caps ignore cancelled/expired. Re-evaluation acts only when net falls below the tier the reward was granted under: unclaimed rewards are lowered or cancelled, claimed or later are flagged for review with no clawback; cancelled/expired never recreated; tier edits alone change nothing.
- Adds SaleRewardHook (DB::afterCommit, try/catch, logged) gated by config rewards.enabled (env REWARDS_ENABLED, default false) so no rewards are created until send and claim exist. Hooks added to RecordStockSale (before return), RecordStockSalePayment (now stores $payment then hooks), RecordSaleReturn (when linked to a sale). Backups /tmp/*.rewards4.bak. config/rewards.php gains enabled, cap_per_day, cap_per_30_days; .env.example gains three lines.
- Tests: tests/Feature/Rewards/EvaluateSaleRewardTest (22), SaleRewardHookTest (5), Concerns/BuildsRewardWorld fixtures trait. Results pending.
- Deploy note: sales recorded before REWARDS_ENABLED is turned on are never rewarded; enable only at Phase 12.
- Known limits: cap check is soft under near-simultaneous sales at two stores (unique stock_sale_id is the hard guarantee); staff-phone block only protects staff with a saved phone; capped sales leave only a log line.
- Ticked pending test output: [ ] 4.1 [ ] 4.2 [ ] 4.3 [ ] 4.4. Next: Phase 5 (customer forms: WhatsApp number, consent, edit page).
- Status: IMPLEMENTED, NOT VERIFIED.


### 2026-12-13 - Customer Rewards: PHASE 4 (reward creation) - VERIFIED (test level)
- User-run: php -l clean on all 9 files; hooks present in RecordStockSale, RecordStockSalePayment and RecordSaleReturn; config/rewards.php gains enabled, cap_per_day, cap_per_30_days; .env.example gains REWARDS_ENABLED=false, REWARDS_CAP_PER_DAY=1, REWARDS_CAP_PER_30_DAYS=5.
- Failing test diagnosed as a fixture defect: it sold 5 x 10,000 = 50,000 exactly and returned 0.001 units, a 10.00 return value, so net 49,990 correctly fell to the 400 tier. Application behaviour was correct (an earlier note blaming 0.01 rounding was wrong). Fixed in the test only: 5 x 12,000 = 60,000. Backup /tmp/EvaluateSaleRewardTest.php.p4fix.bak.
- `php artisan test tests/Feature/Rewards` (user-run): 50 passed / 174 assertions. SaleRewardHookTest 5 passed (flag off creates nothing; sale, final payment and full return hooks work; a failing evaluation never breaks the sale).
- Regression (user-run): tests/Feature/Stock + Stores --filter="Sale|Return|Payment|Customer|Credit": 350 passed / 1409 assertions / 0 failed.
- Ticked: [x] 4.1 [x] 4.2 [x] 4.3 [x] 4.4. REWARDS_ENABLED stays false until Phase 12.
- Known limits unchanged: cap check is soft under near-simultaneous sales at two stores (unique stock_sale_id is the hard guarantee); staff-phone block only protects staff with a saved phone.
- Not done: full suite since Phase 4; commit of Phase 2-4 files (status unconfirmed); push (credential issue).
- Next: Phase 5 (WhatsApp number and consent on customer forms, customer edit page, sale-form hint).



### 2026-12-13 - Customer Rewards: PHASE 5 (customer WhatsApp number, consent, edit page, sale hint) - VERIFIED (test level)
- Phase 4 closed first: tests/Feature/Rewards 50 passed / 174 assertions after the fixture fix (5 x 12,000 sale).
- Added App\Support\Rewards\CustomerWhatsAppConsent (rules and attributes), UpdateStoreCustomer action, RegisterStoreCustomer now accepts whatsapp_number and whatsapp_consent, StoreCustomersController edit and update, routes stores.customers.edit and .update, WhatsApp number and consent fields on the create form, new edit view, and a reward-status hint under the customer select on the sale form (Eligible for rewards, No WhatsApp consent, No usable number).
- Rules: blank number means use the phone; consent needs a usable number; ticking records whatsapp_consent_at and whatsapp_consent_by; unticking clears both; editing other fields keeps an existing stamp; other-store customers are 404 or 403.
- User-run: php -l clean; 5 customer routes registered; CustomerHttpTest 8 passed / 25; CustomerWhatsAppConsentTest + CustomerHttpTest + Stores --filter=Sale: 84 passed / 313 assertions.
- Consent wording on the form is a DRAFT pending the lawyer.
- Not verified: browser (hint, edit page); the hint has no render test. Edit links on the customers list applied by a separate script (see next entry).
- Ticked: [x] 5.1 [ ] 5.2 pending browser. REWARDS_ENABLED stays false.
- Next: Phase 6 (signed read-only receipt page).



### 2026-12-13 - Customer Rewards: PHASE 5 links and PHASE 6 (signed receipt page) - VERIFIED (test level)
- Phase 5 Edit links: CustomerHttpTest + CustomerWhatsAppConsentTest 14 passed / 47 assertions (user-run). Phase 5 browser check still pending.
- Phase 6 added SaleReceiptUrl (URL::signedRoute, no expiry), PublicReceiptController, route receipts.show (signed + throttle 30/min, whereNumber), receipts/show view on layouts.public, SaleReceiptTest. Receipt shows store, sale number and date, items, total, returns and net, paid, balance, payments (date, method, amount); no cost, profit, staff, tips, references, notes or phone. Headers noindex, no-referrer, no-store.
- Finding: route model binding runs before the signed middleware, so a tampered id that does not exist returns 404, not 403. Nothing leaks; the test now tampers to an existing second sale so the signature itself is proven (403). Backup /tmp/SaleReceiptTest.php.p6fix.bak.
- Test result after fix: record from the run.
- Not verified: browser view of the receipt (item name field description vs name unconfirmed visually); APP_URL is localhost so links are unusable on phones until the production domain (blocker 0.5).
- Ticked: [x] 6.1 [ ] 6.2 pending rerun. REWARDS_ENABLED stays false.
- Next: Phase 7 (SendSaleRewardWhatsApp job, template config, hashed claim token).




### 2026-12-13 - Customer Rewards: PHASE 6 result and PHASE 7 (claim token, WhatsApp send job) - VERIFIED (test level)
- Phase 6 result: SaleReceiptTest 6 passed / 20 assertions (user-run) after the tamper test used an existing second sale.
- Phase 7 added RewardClaimUrl (url /rewards/claim/{token}; route arrives in Phase 8), SendSaleRewardWhatsApp (queued, ShouldBeEncrypted, tries 3, backoff 30/120; skips when WhatsApp is off, reward not pending, already sent, expired or token hash mismatch; permanent 4xx fails, 429/5xx retry; on success sets status sent, sent_at and a sent event; failed() logs and records send_failed), and EvaluateSaleReward::issueClaim (random 40-char token, only the SHA-256 hash stored, claim_expires_at = now + rewards.claim_days, job dispatched after commit; only on creation and only when rewards.enabled).
- Config: services.whatsapp.templates.sale_reward (env WHATSAPP_TEMPLATE_SALE_REWARD, default sale_reward_v1; body variables: first name, reward amount, receipt link, claim link), rewards.claim_days (env REWARDS_CLAIM_DAYS, default 7), .env.example lines added.
- User-run: `php artisan test tests/Feature/Rewards` 62 passed / 223 assertions.
- Limits: the claim link is dead until Phase 8; if WhatsApp is off when a reward is created, the token exists but no message goes out and there is no resend yet (Phase 9/10 admin retry); the Meta template sale_reward_v1 is not yet created or approved (blocker 0.4). REWARDS_ENABLED stays false.
- Ticked: [x] 7.1 [x] 7.2 [x] 7.3 [x] 7.4.
- Next: Phase 8 (throttled claim page, network and airtime or data choice, locked single-use claim).



### 2026-12-13 - Customer Rewards: PHASE 7 result and PHASE 8 (claim page) - VERIFIED (test level)
- Phase 7 result: tests/Feature/Rewards 62 passed / 223 assertions (user-run).
- Phase 8 added routes rewards.claim.show (GET, throttle 30/min) and rewards.claim.store (POST, throttle 5/min), token pattern [A-Za-z0-9]{40}; ClaimSaleReward (hash lookup, row lock, status pending or sent and unexpired, sets claimed, claimed_at, network, product_type, clears claim_token_hash so the link is single use, logs a claimed event); PublicRewardClaimController; views rewards/claim show, done, invalid on layouts.public; config rewards.networks (mtn, airtel, glo, 9mobile) and rewards.products (airtime only).
- Rules: the page shows the amount and a masked phone; the reward goes only to the number on record (posted phone ignored); any unknown, used, expired or cancelled link shows one generic 404 page; headers noindex, no-referrer, no-store.
- User-run: `php artisan test tests/Feature/Rewards` 69 passed / 257 assertions (RewardClaimTest 7).
- Decision: airtime only for the first release; data option deferred until the vendor plan list exists (add 'data' to rewards.products then).
- Not verified: browser; spinner label on the claim button; link usable only on a real domain (blocker 0.5). REWARDS_ENABLED stays false. A claimed reward waits for delivery (Phase 9).
- Ticked: [x] 8.1 [x] 8.2 [x] 8.3 [x] 8.4.
- Next: Phase 9 (vendor client behind an interface, DeliverReward, requery command, admin retry).

### 2026-12-13 - Customer Rewards: PHASE 9 (9.1-9.3 applied) VERIFIED; VTPASS DOCS REVIEWED; 9.6 plan fixed
- Verified (user-run): php -l clean on 11 files; command rewards:requery registered (plan name was rewards:requery-deliveries); tests/Feature/Rewards 77 passed / 281 assertions (69 earlier + DeliverRewardTest 8: claim queues one job, delivered settles, failed keeps reason and reference, unknown or thrown error stays unknown, second run never buys again, unclaimed not delivered, requery settles with the same reference, requery leaves fresh or still-unknown rewards alone).
- Confirmed from reads: ClaimSaleReward dispatches DeliverSaleRewardJob after commit; config/rewards.php has vendor=fake and products=[airtime]. Not done (INFERRED): routes/console.php has no schedule; no retry action or rewards.manage permission; no delivery_attempts migration seen; fake-vendor production guard unconfirmed. Commit state of Phases 2-9 UNKNOWN.
- VTpass docs reviewed (user-supplied link): sandbox https://sandbox.vtpass.com/api/, live https://vtpass.com/api/; live needs a support provisioning request after sandbox testing; keys from profile API Keys tab with authentication type all or API keys, public and secret keys shown once; POST needs api-key and secret-key headers, GET needs api-key and public-key; POST /pay (request_id, serviceID, amount, phone) and POST /requery (request_id); serviceIDs mtn and etisalat (9mobile) confirmed, airtel and glo UNCONFIRMED; request_id must be 12+ chars with the first 12 = YYYYMMDDHHmm in Africa/Lagos; sandbox numbers 08011111111 success, 201000000000 pending, 500000000000 unexpected, 400000000000 no response, 300000000000 timeout, others failed; response codes 027 (IP not whitelisted) and 028 (product not whitelisted) can block live; whitelist page not yet read.
- Mapping rule (their guidance: unclear = pending, then requery): 000+delivered = delivered; 000 pending/initiated, 099, 089, 014, 083, other codes, 5xx, timeout, no or unreadable response = unknown (requery, never rebuy); 016, 091, 040 = failed (new reference allowed); definitive refusals 010 011 012 013 017 018 019 021 022 023 024 027 028 031 032 034 035 085 087 = failed with reason, 018 and 023/027/028/087 also alert admin; requery 015 = failed only after about 10 minutes. Reference generated at the delivering commit with a Lagos timestamp prefix (fresh reference before any call if the date changed). Phone 234XXXXXXXXXX sent as 0XXXXXXXXXX, non-234 numbers fail. Networks mtn, airtel (unconfirmed), glo (unconfirmed), 9mobile = etisalat. Amount sent as a whole number. No webhook in v1; poll requery every 5 minutes. Keys only in .env (VTPASS_BASE_URL, VTPASS_API_KEY, VTPASS_PUBLIC_KEY, VTPASS_SECRET_KEY).
- Phase 9 steps: [x] 9.1 interface and fake; [x] 9.2 DeliverReward and job; [~] 9.3 requery (command exists, no schedule); [ ] 9.3b schedule every 5 minutes; [ ] 9.4 RetryRewardDelivery, delivery_attempts migration, rewards.manage, RbacTest; [ ] 9.5 tests for retry, schedule, production guard; [ ] 9.6a config and .env.example; [ ] 9.6b VtpassAirtimeVendor; [ ] 9.6c Http::fake tests for every mapping row; [ ] 9.6d rewards:vtpass-check (lists airtime services); [ ] 9.6e sandbox-only command with the documented test numbers (refuses the live URL); [ ] 9.6f go-live (live account, provisioning request, IP and product whitelisting, funded float, REWARDS_VENDOR=vtpass).
- User actions: create sandbox account, generate keys into local .env (never in chat), read the Whitelist Products page.
- Status: 9.1-9.3 VERIFIED at test level; 9.6 DESIGN fixed, no VTpass code written yet.

### 2026-12-13 - Customer Rewards: PHASE 9.6a-c (VTpass client) - SCRIPT SUPPLIED (not yet run or verified)
- Findings from reads (user-run): DeliverReward built references like OYR0000012-AB12CD, which VTpass would reject (first 12 chars must be the Lagos YYYYMMDDHHmm); AirtimeVendors allowed the fake vendor in every environment (customers would see delivered with no airtime in production); VendorResult had no code or details; a misconfigured vendor leaves a reward claimed forever (job tries=1, nothing re-dispatches) - to fix in 9.3c; routes/console.php has no schedule and the app has never used the scheduler, so rewards:requery needs a schedule and a server schedule:run cron; git shows only Phases 2-3 committed (1f1e66a), Phases 4-9 uncommitted.
- Adds VendorReference (Lagos YYYYMMDDHHmm + OYR + padded id + 6 random), VtpassAirtimeVendor (POST /pay and /requery, headers api-key and secret-key, form body, 20s timeout, local phone 0803..., whole-naira amount, network map mtn/airtel/glo/9mobile=etisalat, sandboxPurchase probe that refuses a non-sandbox URL), extends VendorResult with optional code and details, AirtimeVendors gains vtpass and refuses the fake vendor and the sandbox URL in production, DeliverReward uses VendorReference and records vendor code and details in events, config/rewards.php vtpass block (VTPASS_API_KEY falling back to VTPASS_KEY, secret, public, base url, timeout, service ids), .env.example lines.
- Safety rules: anything unclear (timeout, 5xx, unreadable body, 099, 089, 014, 083, other codes, 000 with pending/initiated) = unknown, requeried, never rebought; on a purchase the listed refusal codes (013 017 018 019 021-024 027 028 031 032 034 035 085 087 plus 010 011 012 016 091 040) = failed; on a requery ONLY 016, 091, 040 = failed, and 015 (no record) = failed only when the reference is at least 10 minutes old, so a broken requery can never lead to a second purchase.
- Assumptions to confirm in the sandbox: form-encoded body, local phone format, airtel and glo service ids (docs confirmed mtn and etisalat only).
- Tests written: VtpassAirtimeVendorTest (about 22), RewardReferenceTest (4). Results pending. Backups /tmp/*.vtpass1.bak.
- Remaining Phase 9: [ ] 9.3b schedule rewards:requery every 5 minutes; [ ] 9.3c re-dispatch rewards stuck in claimed and flag unknown older than 24h; [ ] 9.4 RetryRewardDelivery, delivery_attempts migration, rewards.manage, RbacTest; [ ] 9.5 tests for these; [ ] 9.6d rewards:vtpass-check (lists airtime services); [ ] 9.6e sandbox command using the documented test numbers; [ ] 9.6f go-live (live account and provisioning request, IP and product whitelisting, funded float, REWARDS_VENDOR=vtpass, server cron for schedule:run, queue worker).
- Status: IMPLEMENTED, NOT VERIFIED. Commit Phases 4-9 after this passes.


### 2026-12-13 - Customer Rewards: test environment leak fixed (phpunit pin)
- Confirmed (user-run): .env line 115 has REWARDS_ENABLED=true; phpunit.xml did not pin it. SendSaleRewardWhatsAppTest "no token or job when rewards are disabled" failed even after setting config false inside the test, because rewardSale() ran first and SaleRewardHook created the reward and token while the .env flag was true. Application behaviour is correct.
- Fix: phpunit.xml now pins REWARDS_ENABLED=false and REWARDS_VENDOR=fake (backup /tmp/phpunit.xml.rewards.bak). Local .env is unchanged and stays true for sandbox testing.
- Result: record from the run (expected 100 passed).
- Still open: .env.example must hold only blank VTpass placeholders (VTPASS_KEY lines to remove); 9.3b schedule, 9.3c stuck-claimed re-dispatch, 9.4 retry, 9.6d/e/f; commit of Phases 4-9; push (credential issue).


### 2026-12-13 - Customer Rewards: phpunit pin VERIFIED; secrets check; 9.3b schedule
- User-run: `php artisan test tests/Feature/Rewards` 100 passed / 395 assertions after the phpunit pin (REWARDS_ENABLED=false, REWARDS_VENDOR=fake).
- Finding: .env.example (tracked) held VTPASS_KEY, VTPASS_PUBLIC_KEY and VTPASS_SECRET_KEY lines that look like real key prefixes (masked in the terminal, unconfirmed). .env is gitignored. Script blanks them and drops the duplicate VTPASS_KEY. If git history shows the values (git log -S), the VTpass keys must be regenerated.
- 9.3b: routes/console.php had no schedule; script adds Schedule::command('rewards:requery')->everyFiveMinutes()->withoutOverlapping()->runInBackground(). Result: record from schedule:list. Server cron for schedule:run still needed (go-live 9.6f).
- Remaining Phase 9: [ ] 9.3c re-dispatch stuck-claimed, flag unknown older than 24h; [ ] 9.4 retry, delivery_attempts, rewards.manage; [ ] 9.5 tests; [ ] 9.6d rewards:vtpass-check; [ ] 9.6e sandbox command; [ ] 9.6f go-live.
- Not done: commit of Phases 4-9; push (credential issue).


### 2026-12-13 - Customer Rewards: 9.3b VERIFIED; 9.3c (stuck claims, old unknowns) - IMPLEMENTED
- 9.3b verified (user-run): schedule:list shows */5 * * * * rewards:requery; .env.example VTpass block blanked and VTPASS_KEY duplicate removed; git log -S"PK_4" on .env.example printed nothing, so the key prefixes were never committed. Server cron for schedule:run still needed (go-live 9.6f).
- 9.3c: RequeryRewards gains redispatchStuckClaims (claimed more than 10 minutes, cap 20 per run, delivery job again; safe because DeliverReward locks and needs claimed) and flagOldUnknowns (unknown over 24 hours, sets needs_review_at and reason, one flagged_for_review event, never fails or re-buys). rewards:requery now runs the vendor requery inside try/catch, always flags and re-dispatches, prints the three counts, and exits with failure when the vendor requery threw.
- Tests: RewardMaintenanceTest (5). Result: record from the run (expected 105 passed). No cap test written.
- Remaining Phase 9: [ ] 9.4 RetryRewardDelivery, delivery_attempts, rewards.manage, RbacTest; [ ] 9.5 tests; [ ] 9.6d rewards:vtpass-check; [ ] 9.6e sandbox command; [ ] 9.6f go-live.
- Not done: commit of Phases 4-9; push (credential issue).


### 2026-12-13 - Customer Rewards: 9.3c VERIFIED; 9.4 (admin retry action) - IMPLEMENTED
- 9.3c verified (user-run): tests/Feature/Rewards 105 passed / 407 assertions (RewardMaintenanceTest 5).
- 9.4 design change: no delivery_attempts table; retries are counted from retry_requested events, so there is one source of truth.
- Added permission rewards.manage (RbacSeeder definition; granted to admin and finance; super-admin automatic; RbacTest list updated) and RetryRewardDelivery: active actor with rewards.manage, reason 10-300 chars, reward must be failed, vendor queried first with the old reference (delivered settles without rebuying; unknown or error refuses; failed proceeds), at most 3 retries, the recorder of the sale cannot retry it, old reference and failure reason archived in a retry_requested event, status back to claimed with a cleared reference, delivery job dispatched after commit.
- Tests: RetryRewardDeliveryTest (8). Result: record from the run.
- Deploy: run RbacSeeder on every environment.
- Remaining Phase 9: [ ] 9.6d rewards:vtpass-check; [ ] 9.6e sandbox command; [ ] 9.6f go-live. Phase 10 (list, tier editor, retry screen, bell item, cost report) next.
- Not done: commit of Phases 4-9; push (credential issue).


### 2026-12-13 - Customer Rewards: 9.4 (admin retry action) - VERIFIED (test level)
- User-run: `php artisan test tests/Feature/Rewards tests/Feature/RbacTest.php` 128 passed / 588 assertions (Rewards 113 incl. RetryRewardDeliveryTest 8; RbacTest 15).
- Verified: failed reward retried with old reference archived in a retry_requested event; vendor "delivered" settles without rebuying; unclear vendor answer refuses; fourth retry refused; only failed rewards; short reason, missing permission, inactive actor and the sale's own recorder refused.
- Not built: any HTTP or screen entry point (Phase 10). Run RbacSeeder on every environment so admin and finance hold rewards.manage.
- Ticked: [x] 9.4 [x] 9.5. Remaining Phase 9: [ ] 9.6d rewards:vtpass-check; [ ] 9.6e sandbox command; [ ] 9.6f go-live.


### 2026-12-13 - Customer Rewards: PHASE 10.1 (rewards.view, CustomerRewardPolicy) - IMPLEMENTED
- Decision: Phase 10 builds the staff screens on the model of the store credit admin page. Build order: 10.1 permission and policy, 10.2 list, 10.3 detail and retry dialog, 10.4 tier editor, 10.5 bell item, 10.6 cost report. 9.6d to 9.6f (VTpass check, sandbox, go-live) are paused until the VTpass docs for service listing and balance are available.
- 10.1 adds permission rewards.view (admin and finance; super-admin automatic; RbacTest list updated) and CustomerRewardPolicy: viewAny and view need rewards.view or rewards.manage and an active user; retry needs rewards.manage, a failed reward and an actor who did not record the sale; manage needs rewards.manage.
- Tests: CustomerRewardPolicyTest (3). Result: record from the run (expected 131 passed with Rewards and RbacTest).
- Deploy: run RbacSeeder on every environment.
- Not built: list, detail page, retry dialog, tier editor, bell item, cost report (10.2 to 10.6).


### 2026-12-13 - Customer Rewards: PHASE 10.1 (rewards.view, CustomerRewardPolicy) - VERIFIED (test level)
- User-run: `php artisan test tests/Feature/Rewards tests/Feature/RbacTest.php` 131 passed / 599 assertions (CustomerRewardPolicyTest 3).
- Ticked: [x] 10.1. Next: 10.2 rewards list (tabs, search, store filter, pagination, masked phone) and nav link.


### 2026-12-13 - Customer Rewards: PHASE 10.2 (rewards list) - VERIFIED (test level)
- Added route rewards.manage.index (GET /rewards), RewardAdminController@index (Gate viewAny; tabs attention, progress, delivered, closed, all with unfiltered counts; search by sale number or last 4 digits of the phone; store filter; 20 per page), view rewards/manage/index (phone masked first 4 + **** + last 3), and a "Rewards" nav link under Administration gated by viewAny.
- User-run: `php artisan test tests/Feature/Rewards` 119 passed / 448 assertions (RewardAdminListTest 3: access needs rewards.view, tabs and masked phone, search). An earlier note expecting 106 was a miscount.
- Not verified: browser (tabs, phone width, nav link). No detail page yet, so rows are not clickable.
- Ticked: [x] 10.2. Next: 10.3 detail page with event timeline and Retry dialog.

### 2026-12-13 - Customer Rewards: PHASE 10.4 (tier editor) - SCRIPT SUPPLIED (not yet run or verified)
- Decisions applied by default (user sent reads but did not answer): rewards.settings for super-admin only (no role grant, so only the automatic super-admin grant); a higher tier may never pay less than a lower one (equal allowed); switching off the last active tier needs a confirmation tick. User did not report the commit checks, so Phases 4-10.3 may still be uncommitted.
- Adds permission rewards.settings (RbacSeeder block copied from rewards.view; RbacTest list entry), CustomerRewardPolicy viewTiers (view, manage or settings) and manageTiers (settings), UpdateRewardTier action (create and update inside one transaction with all tiers locked; reward whole naira, above zero and not above rewards.max_reward; new lower bound whole naira, at least 1000, unique; lower bound never changes after creation; non-decreasing rewards across active tiers; nothing-changed refused; last active tier needs confirm_none; reason 10-300; audit row per change with action created, updated, activated or deactivated, old and new values and actor; tiers are never deleted), RewardTierController (index with a try-an-amount preview, store, update; refused changes reopen the right dialog), routes rewards.tiers.index (GET /rewards/tiers), rewards.tiers.store (POST, throttle 20/min), rewards.tiers.update (PATCH, numeric, throttle 20/min), view rewards/manage/tiers.blade.php, a Reward tiers link in the rewards list hero, tests/Feature/Rewards/RewardTierEditorTest (18).
- Existing rewards keep their snapshot; a test proves a tier edit and a tier switch-off leave a pending reward unchanged.
- Backups /tmp/*.tiers.bak. Deploy: run RbacSeeder on every environment.
- Not built: Mark reviewed action for rewards flagged needs_review_at; bell item (10.5); cost report (10.6). Results pending.
- Status: IMPLEMENTED, NOT VERIFIED.


### 2026-12-13 - Customer Rewards: PHASE 10.3 (detail page, retry dialog) and 10.4 (tier editor) - VERIFIED (test level)
- 10.3 was never logged separately. Added routes rewards.manage.show (GET) and rewards.manage.retry (POST, throttle 10/min), RewardAdminController show and retry, view rewards/manage/show (masked phone, vendor reference, failure and review reasons, event timeline, no token hash), a Retry dialog shown only when the retry gate passes, and sale-number links in the list. RewardAdminShowTest 5 passed.
- 10.4 verified: RewardTierEditorTest 18 passed (audit row per change, cap enforced, whole-naira amounts, higher tier never pays less, lower bound immutable, switching off the last tier needs confirmation, existing rewards never change, preview). rewards.settings is super-admin only (no role grant).
- User-run: `php artisan test tests/Feature/Rewards` 142 passed / 590 assertions; RewardTierEditorTest + RbacTest 33 passed / 292 assertions; routes rewards.tiers.index, .store, .update registered; view:cache clean; RbacSeeder run.
- Ticked: [x] 10.3 [x] 10.4. Not built: Mark reviewed action for rewards flagged needs_review_at; bell item (10.5); cost report (10.6). Not verified: browser.
- CHANGE REQUEST (user): the reward link must also be sent to the customer's email, in addition to WhatsApp. Design pending (see next entry).
- Not done: commit of Phases 4-10; push (credential issue). Deploy: run RbacSeeder on every environment.


### 2026-12-13 - Customer Rewards: CHANGE CONTROL - separate WhatsApp consent REMOVED (design)
- Decision (user): no separate consent. Consent is part of recording a sale under Oneyard policy. Supersedes the Phase 4 and 5 consent rules.
- Scope: EvaluateSaleReward no longer requires whatsapp_consent_at; consent checkbox removed from customer create and edit pages; sale-form hint no longer shows a consent state; CustomerWhatsAppConsent keeps only number validation. Columns whatsapp_consent_at and whatsapp_consent_by stay unused (no migration). Caps, staff-phone block, fully-paid rule and active-customer check are unchanged.
- Follow-on: the reward link will also be sent by email (new queued, encrypted, rate-limited SendSaleRewardEmail using the same token), with no consent gate.
- Note: sale terms or receipt should state that the customer may be contacted about the purchase and rewards. Wording is for the owner and lawyer.
- Status: DESIGN ONLY. No code changed; fixture and test reads requested.


### 2026-12-13 - Customer Rewards: separate WhatsApp consent REMOVED - IMPLEMENTED (results pending)
- EvaluateSaleReward no longer requires consent; sale-form hint shows only Eligible or No usable number; consent checkbox removed from customer create and edit; CustomerWhatsAppConsent now validates the optional WhatsApp number only; controllers stop passing the consent flag; fixture and the no-consent test removed; CustomerWhatsAppConsentTest rewritten (5). Columns whatsapp_consent_at and whatsapp_consent_by stay unused. Backups /tmp/*.noconsent.bak.
- Next: reward link by email (SendSaleRewardEmail, same token, queued, encrypted, rate-limited).


### 2026-12-13 - Customer Rewards: reward link by email - VERIFIED (test level)
- User-run: `php artisan test tests/Feature/Rewards` 147 passed / 600 assertions (SendSaleRewardEmailTest 6: both channels queued with the same token and only the hash stored; email sent once with claim and receipt links; no email address sends nothing; cancelled, expired or wrong-token rewards skipped; reward already marked sent by WhatsApp still gets its email; failure recorded as email_failed). Grep confirms no whatsapp_consent references remain except an intentional assertDontSee in the customer test.
- Not verified: real mail delivery (Mailtrap rate limit), browser view of the email.
- Remaining: 10.5 bell item and Mark reviewed action; 10.6 cost report; Phase 11 abuse tests and sharded full suite; Phase 12 go-live; 9.6d-f VTpass check and go-live; commit of Phases 4-10 (uncommitted); push (credential issue).


### 2026-12-13 - Customer Rewards: consent removal VERIFIED; reward link by email - IMPLEMENTED (results pending)
- Consent removal verified (user-run): `php artisan test tests/Feature/Rewards tests/Feature/Stores --filter="Reward|Customer|Sale"` 242 passed / 946 assertions.
- Email channel: SendSaleRewardEmail (queued, ShouldBeEncrypted, RateLimited mail, tries 5, backoff), SaleRewardLink mailable and emails/rewards/sale-reward view; EvaluateSaleReward::issueClaim now dispatches WhatsApp and email jobs after commit with the same raw token. Email needs the customer's email, a pending or sent unexpired reward, a matching token hash and no earlier emailed event; success records an emailed event, failure an email_failed event. Channels are independent.
- Tests: SendSaleRewardEmailTest (6). Result: record from the run.
- Not verified: real mail delivery (Mailtrap rate limit applies), browser view of the email.
- Remaining: Phase 10.5 bell item, Mark reviewed action, 10.6 cost report, Phase 11 abuse tests and full suite, Phase 12 go-live; 9.6d-f VTpass check and go-live; commit of Phases 4-10; push (credential issue).


### 2026-12-13 - Customer Rewards: reward email VERIFIED; 10.5 script aborted (no change)
- User-run: `php artisan test tests/Feature/Rewards tests/Feature/NotificationFeedTest.php` 151 passed / 608 assertions.
- The 10.5 script (bell item, Mark reviewed) aborted at its first anchor check: the withdrawalItems merge line was not found in NotificationFeed::forUser. Nothing was written. Waiting for the forUser structure before re-issuing.
- Remaining: 10.5 bell item and Mark reviewed; 10.6 cost report; Phase 11; Phase 12; 9.6d-f; commit of Phases 4-10 (uncommitted); push (credential issue).


### 2026-12-13 - Customer Rewards: 10.5 (bell item) and Mark reviewed - IMPLEMENTED (results pending)
- The first attempt aborted because NotificationFeed::forUser merges groups in one multi-line array_merge call; the anchor is now the self::withdrawalItems($user), line inside it.
- Added NotificationFeed::rewardItems (rewards.manage holders; count of failed, unknown or flagged rewards; cached 120 seconds; links to rewards.manage.index?tab=attention), MarkRewardReviewed (rewards.manage, note 10-300 chars, flagged rewards only, the sale's recorder refused, clears needs_review_at and review_reason, review_cleared event keeps the old reason, status and delivery untouched), CustomerRewardPolicy::markReviewed, route rewards.manage.reviewed (POST, throttle 10/min), Mark reviewed dialog on the detail page.
- Tests: MarkRewardReviewedTest (4), RewardBellItemTest (3). Result: record from the run.
- Remaining: 10.6 cost report; Phase 11 abuse tests and sharded full suite; Phase 12 go-live; 9.6d-f VTpass check and go-live; commit of Phases 4-10 (uncommitted); push (credential issue).


### 2026-12-13 - Customer Rewards: 10.5 applied; 157 passed / 1 failed (test fixture)
- User-run: script applied; php -l clean; route rewards.manage.reviewed registered; `php artisan test tests/Feature/Rewards tests/Feature/NotificationFeedTest.php` 157 passed / 1 failed / 627 assertions. RewardBellItemTest and 3 of 4 MarkRewardReviewedTest tests pass.
- Failing: MarkRewardReviewedTest "an unflagged reward cannot be reviewed...". Cause: the test created two rewards for the same customer phone, so the per-phone daily cap (correctly) returned no second reward and forceFill ran on null. Application correct; fix is test-only (distinct phone for the second customer).

### 2026-12-13 - Customer Rewards: 10.5 (bell item, Mark reviewed) - 157 passed / 1 failed (test fixture)
- User-run: php -l clean (7 files), view:cache clean, route rewards.manage.reviewed registered. `php artisan test tests/Feature/Rewards tests/Feature/NotificationFeedTest.php`: 157 passed / 1 failed / 627 assertions. RewardBellItemTest 3 passed; MarkRewardReviewedTest 3 of 4 passed.
- Failure: "an unflagged reward cannot be reviewed..." (line 47, forceFill on null). The test makes two rewards for the same customer phone, so the per-phone daily cap correctly returns no second reward. Application correct; fix is test-only (distinct phone for the second customer).
- Remaining: 10.6 cost report; Phase 11 abuse tests and sharded full suite; Phase 12 go-live; 9.6d-f VTpass check and go-live; commit of Phases 4-10 (uncommitted); push (credential issue).

### 2026-12-13 - Customer Rewards: 10.5 (bell item, Mark reviewed) - VERIFIED (test level)
- Fixed the MarkRewardReviewedTest fixture: each created reward now uses a unique customer phone, so the per-phone daily cap no longer returns null for the second reward. Backup /tmp/MarkRewardReviewedTest.php.phone.bak. No application change.
- User-run: `php artisan test tests/Feature/Rewards/MarkRewardReviewedTest.php` 4 passed / 15 assertions. Earlier combined run: 157 passed / 1 failed before this fix; the failing test now passes (expected 158 passed across tests/Feature/Rewards and NotificationFeedTest; combined re-run not yet reported).
- Verified: manager clears the flag and a review_cleared event keeps the old reason; short note refused; viewers and the sale recorder refused; unflagged reward cannot be reviewed and the button follows the flag. RewardBellItemTest 3 passed (earlier run).
- Ticked: [x] 10.5. Not verified: browser (bell item, Mark reviewed dialog).
- Remaining: 10.6 cost report; Phase 11 abuse tests and sharded full suite; Phase 12 go-live; 9.6d-f VTpass check and go-live; commit of Phases 4-10 (uncommitted); push (credential issue).

### 2026-12-13 - Customer Rewards: PHASE 10.6 (cost report) - VERIFIED (test level)
- Added RewardReportController (read-only, Gate viewAny, aggregate queries only), route rewards.manage.report (GET /rewards/report, registered right after the /rewards index route), view rewards/manage/report, a Cost report link beside Reward tiers on the rewards list, and RewardReportTest. Backups /tmp/web.php.report.bak and /tmp/rewards-index.report.bak.
- Rules: Spent = delivered rewards summed on reward_amount by delivered_at; other figures (committed, pending, failed, cancelled or expired, created) counted by created_at; From and To are Lagos days converted to UTC; a missing, malformed or reversed range falls back to the last 30 days; optional store filter; tables by store and delivered by network. No phone numbers, vendor references or token data on the page.
- User-run: php -l clean (controller, routes, test); view:cache clean; route rewards.manage.report registered; `php artisan test tests/Feature/Rewards/RewardReportTest.php` 5 passed / 16 assertions (access needs rewards.view; totals split by status; store filter; Lagos delivery-day boundary; bad range falls back and no phone shown).
- Ticked: [x] 10.6. Phase 10 complete at test level.
- Not verified: browser (report page, phone width, links); full Rewards folder re-run after this step.
- Remaining: Phase 11 abuse tests and sharded full suite; Phase 12 go-live; 9.6d-f VTpass check and go-live; commit of Phases 4-10 (uncommitted); push (credential issue).

### 2026-12-13 - Customer Rewards: Phases 4-10 COMMITTED (1ca630a)
- Commit 1ca630a on wip/coordinator-check-offers (78 files, 6201 insertions): reward evaluation and hooks, receipt and claim pages, vendor interface with fake and VTpass clients, delivery and requery, retry, mark reviewed, tier editor, rewards list and detail, cost report, bell item, customer WhatsApp number and edit page, permissions, config, tests. Staged by name; git diff --cached showed no .bak, scripts, .env or migration files.
- Left out on purpose: scripts/build-release.sh (unrelated 12-line change) and this log.
- Not pushed (credential issue). Deploy: run RbacSeeder and rewards:seed-tiers on every environment; REWARDS_ENABLED stays false until Phase 12.
- Next: Phase 11 abuse tests (claim link single use and tampering, posted phone ignored, cap across stores, no token/phone/key in logs or flash), then the sharded full suite on this committed tree.

### 2026-12-14 - Full Suite After Customer Rewards Phases 4-10: VERIFIED
- User-run, sharded (`php -d memory_limit=1G vendor/bin/pest --shard=N/2`) on commit 1ca630a: shard 1 of 2 1402 passed / 5107 assertions (162 of 324 files); shard 2 of 2 1208 passed / 4713 assertions (162 of 324 files). Combined 2610 passed / 0 failed.
- Queue worker output (user-run, local): many SendArbitrageMail FAIL lines (likely the Mailtrap rate limit seen on 2026-10-16; exception text not seen), one SendSaleRewardWhatsApp FAIL then DONE, and SendSaleRewardEmail DONE. Causes not yet read; queue:failed and the log tail requested.
- Not verified: browser checks; Phase 11 abuse tests not yet written.
- Remaining: Phase 11 abuse tests; Phase 12 go-live; 9.6d-f VTpass check and go-live; push (credential issue); log commit.

### 2026-12-14 - TROUBLESHOOT: Queue Failures Diagnosed (no code change)
- SendArbitrageMail failures (ArbitragePoolShareCredited, rows back to 2026-12-07): ParseError "unexpected end of file, expecting elseif/else/endif" from a compiled view in storage/framework/views. The template emails/arbitrage/pool-share-credited.blade.php is balanced (1 @if, 1 @endif, line 24). Cause: stale or half-written compiled view cache. An earlier guess blaming the Mailtrap rate limit was wrong for these rows.
- Fix applied (user-run): php artisan view:clear and view:cache succeeded. Pending: queue:restart, retry one failed job by id, confirm it sends. Never queue:retry all.
- SendSaleRewardWhatsApp failure: Meta error 132001 "Template name does not exist in the translation". Template sale_reward_v1 not yet created or approved in Meta (blocker 0.4). Email channel works (SendSaleRewardEmail DONE). Leave job b8361a67-79c4-467b-a2cf-f9ccc1d943d9 until the template exists.
- Full suite stays valid (2610 passed on 1ca630a); tests render views fresh.
- Remaining: Phase 11 abuse tests; Phase 12 go-live; 9.6d-f VTpass; push (credential issue); commit the log.

### 2026-12-14 - Email Views: Glued-Directive Scan and Compile Test
- User-run scan: all arbitrage email views have balanced @if/@endif counts (auto-reinvested 4/4, deposit-declared 1/1, deposit-reviewed 3/3, kyc-reviewed 1/1, kyc-submitted 0/0, partner-welcome 3/3, pool-share-credited 1/1, terms-updated 0/0). The only grep hits were valid @elseif lines in withdrawals/status-updated.blade.php (false positives). The scan covered emails/arbitrage and one directory level under emails only.
- Added tests/Feature/EmailViewsCompileTest (compiles every file under resources/views/emails with Blade and lints the PHP) so a glued directive fails in the suite. Result and the deliberate-failure check to be recorded from the run.
- Open: retry older SendArbitrageMail rows one at a time (b7e69e37-..., f7270c3f-..., 12-07 rows) after deciding whether each partner email is still worth sending; reward WhatsApp job b8361a67-... waits for Meta template sale_reward_v1; commit the view fix, the test and the log.
- Remaining: Phase 11 abuse tests; Phase 12 go-live; 9.6d-f VTpass; push (credential issue).

### 2026-12-14 - Email Compile Test Found a Second Broken View (fix pending)
- User-run: tests/Feature/EmailViewsCompileTest failed on arbitrage/auto-reinvested.blade.php: compiled PHP has "unexpected token endif" at compiled line 36. The @if/@endif counts balance (4/4), so the earlier count scan could not catch it. Implication: auto-reinvested emails would fail in the queue worker like pool-share-credited did (ARBITRAGE_AUTO_REINVEST_ENABLED is true locally).
- The test originally stopped at the first failing file; changed to list every failing file (backup /tmp/EmailViewsCompileTest.bak). Result of the full list and the view contents pending.
- Not yet verified: whether other views also fail; the deliberate-failure check on pool-share-credited was not run.
- Remaining: fix auto-reinvested; retry older SendArbitrageMail rows one at a time; Phase 11 abuse tests; Phase 12; 9.6d-f; push (credential issue); commit fixes, test and log.

### 2026-12-14 - Email Views: Directive Fixes VERIFIED; Compile Test Proven
- User-run: auto-reinvested.blade.php line 35 fixed with directives on their own lines (script 1 applied; the alternative inline-ternary script then aborted with anchor count 0 and changed nothing). view:clear and view:cache clean.
- `php artisan test tests/Feature/EmailViewsCompileTest.php tests/Feature/Arbitrage`: 519 passed / 1881 assertions.
- Deliberate-failure check (user-run): with "@endifX" planted in pool-share-credited the compile test fails and names only that file; after restoring it, the test passes (1 passed / 2 assertions). EmailViewsCompileTest now catches broken email views.
- Open: a space may render before the comma in auto-reinvested when there is no cycle (rendered email not seen); optional switch to an inline ternary (script supplied, not yet run).
- Remaining: retry old SendArbitrageMail rows one at a time (b7e69e37-..., f7270c3f-..., 12-07 rows) after deciding if each is still worth sending; reward WhatsApp job b8361a67-... waits for Meta template sale_reward_v1; commit the two view fixes, EmailViewsCompileTest and the log; Phase 11 abuse tests; Phase 12; 9.6d-f; push (credential issue).

### 2026-12-14 - Rewards: VTpass Sandbox Configured (user-run)
- REWARDS_VENDOR=vtpass, VTPASS_BASE_URL=https://sandbox.vtpass.com/api/ (printed without trailing slash), config:clear and queue:restart ran. Tinker confirms vendor=vtpass and api, public and secret keys set (values not shown).
- Open: URL path joining unverified until the first real call; one test per outcome (08011111111 delivered, 08031234567 failed, 201000000000 unknown or local refusal); paste status, failure_reason and events.


### 2026-12-14 - TROUBLESHOOT: VTpass sandbox switch and missing reward emails
- Requested: claims use VTpass sandbox credentials; existing customers get no email on new sales (new customers do).
- Script scripts/use_vtpass.py supplied (REWARDS_VENDOR=vtpass, sandbox URL). Not yet run or verified.
- Email cause not confirmed (suspect: per-phone reward caps). Read-only checks pending. No application code changed.

### 2026-12-14 - Customer Rewards: TESTING DECISIONS and R-PLAN (honest claim result, admin resend) - DESIGN PRESENTED (awaiting approval)
- Recovered from the pasted log: Phases 1-10.6 committed in 1ca630a; full suite 2610 passed / 0 failed on that commit; reward email channel and consent removal verified; email-view compile test proven; VTpass sandbox switch (scripts/use_vtpass.py) result unrecorded; WhatsApp job fails with Meta 132001 because template sale_reward_v1 is not created (blocker 0.4); log, two email view fixes and EmailViewsCompileTest uncommitted; push blocked by the credential issue.
- User statement: while testing, two customers may share one phone number; this will be tightened later. Cause of missing emails for existing customers is most likely the per-phone cap (1 per Lagos day, 5 per 30 days across stores), which the Phase 4 code logs as "Reward skipped: phone cap reached." Testing fix needs no code: REWARDS_CAP_PER_DAY and REWARDS_CAP_PER_30_DAYS in the local .env (set to 1000, backup /tmp/.env.caps.bak). RESTORE 1 and 5 BEFORE GO-LIVE. phpunit.xml pins its own values.
- Finding: ClaimSaleReward marks the reward claimed, clears the link and queues delivery, and the claim page shows its done message before the vendor answers, so a failed delivery looked like a success. In the VTpass sandbox every number except 08011111111 is designed to fail, which explains the observed failures.
- User requirements: (1) a failed claim must not show a success message; (2) admin and super-admin must be able to resend the reward to that customer.
- Design: R1 signed status page after claim (claimed/delivering: sending with refresh every 5s for up to 2 minutes; delivered: sent to masked phone; failed: could not deliver, team notified, no need to claim again; unknown or still waiting: will message you; cancelled/expired: not available); the word claimed is never a success message. R2 delivered confirmation email once per reward (event), after any delivery path including requery and admin retry; WhatsApp confirmation deferred until a template exists; nothing sent to the customer on failure. R3a Resend link for pending, sent or expired rewards (new token and 7 days, old link replaced, email and WhatsApp, reason 10-300, audit event, max 3, cancelled excluded); existing Retry delivery stays for failed rewards (max 3, vendor asked first). R3b config REWARDS_ALLOW_RECORDER_RETRY (false in code, true in local .env only) because the sale recorder is blocked from retrying their own sale. Both actions need rewards.manage.
- Steps: R0 diagnostics and caps; R1a status route and view and redirect; R1b claim wording and tests; R2 delivered email and tests; R3a resend link; R3b recorder switch; R4 full suite, sandbox walkthrough (success with a customer phone 08011111111, failure with any other number, retry, resend link) and browser check.
- Defaults pending user answer: status page with refresh; delivered email only; nothing on failure; resend link limit 3; recorder switch local only.
- Status: DESIGN ONLY. No application code changed.
### 2026-12-14 - TROUBLESHOOT: Rewards claimed but not delivered
- Evidence (user-run): events for rewards 4, 6, 7 show delivery_started then delivery_unknown "The vendor reply could not be read" (code null). Rewards 2 and 3 delivered via the fake vendor. Cause in VtpassAirtimeVendor unconfirmed (suspect URL join or unreadable body); raw sandbox check pending.
- R1 script applied (RewardStatusUrl, status route and view, controller redirect, RewardClaimStatusTest). RewardClaimTest 4 failures are expected (claim now redirects, not 200) and RewardClaimStatusTest had a fatal helper-name clash (put vs TestCase::put). Test-only fix scripted (scripts/rewards_r1_testfix.py, backups /tmp/*.r1fix.bak), result pending.
- New requirement: existing customers' email and WhatsApp must reach the reward sender; reads requested.
- Status: DIAGNOSING. No application code changed since R1.
### 2026-12-14 - TROUBLESHOOT: R1 tests VERIFIED; VTpass sandbox returns 401
- R1 test fix applied (scripts/rewards_r1_testfix.py): RewardClaimTest and RewardClaimStatusTest 17 passed / 74 assertions (user-run). Claim now redirects to the signed status page; helper put() renamed setReward() to avoid the TestCase::put clash. Backups /tmp/*.r1fix.bak.
- Root cause of rewards 4, 6, 7 delivery_unknown ("vendor reply could not be read", code null): raw sandbox POST to https://sandbox.vtpass.com/api/pay returned HTTP 401 "Invalid Credentials." URL join is correct. Keys on the sandbox profile and .env do not match, or authentication type is wrong (to confirm). Our class treated the non-object body as unknown and never rebought (correct). Improvement pending: record "credentials refused" and alert admin.
- VtpassAirtimeVendor not found at app/Support/Rewards/; real path pending (grep -rln).
- Existing-customer email: RecordStockSale snapshots customer_email; SendSaleRewardEmail reads the customer record email. Suspected cause is an empty email on the existing customer record; check pending.
- Status: DIAGNOSING. No application code changed.
### 2026-12-14 - Rewards R3: resend failed rewards - DESIGN PRESENTED (awaiting answer and approval)
- User reports the claim and delivery flow now works end to end and asks to resend failed rewards to the customer.
- Existing: RetryRewardDelivery (rewards.manage, failed only, reason 10-300, max 3, vendor queried first, recorder blocked) and a Retry dialog on rewards/manage/show. Not built: ResendRewardLink (R3a) and the recorder switch REWARDS_ALLOW_RECORDER_RETRY (R3b).
- Plan: A improve retry visibility and reasons, optional local-only recorder switch; B ResendRewardLink for pending, sent, expired (new token, 7 days, old link dead, both channels, link_resent event, max 3); tests; Rewards suite.
- Reads requested: failed and unknown rewards, RetryRewardDelivery recorder logic, retry wiring in routes, controller and show view.
- Pending: rewards:requery result, end-to-end claim test, env tidy script, caps restore to 1 and 5, R2, R4.
- Status: DESIGN ONLY. No application code changed.
### 2026-12-14 - Rewards R3a: Resend link for uncredited rewards - DESIGN PRESENTED (awaiting approval)
- User decision: option B. Every reward that failed or needs attention and was not credited must be resendable by email or WhatsApp.
- Eligibility: pending, sent, expired resend directly (new token, new 7-day window, old link dead); failed resends only after the vendor is asked about the old reference (delivered settles and refuses; unclear refuses; not delivered archives reference and reason, clears network, product and reference, status back to sent); unknown refused until requery settles it; claimed in flight, delivered and cancelled never. Phone-cap skips have no reward row.
- Plan: ResendRewardLink action, policy rule, route, dialog, link_resent event (no raw token), max 3 per reward, channel choice, send jobs updated to look only at events after the latest link_resent, tests. Defaults: recorder not blocked from resending, WhatsApp fails until Meta template exists.
- Reads requested: both send jobs, RetryRewardDelivery, issueClaim, policy, routes, controller, detail view.
- Pending: rewards:requery result, end-to-end claim test, env tidy script, caps restore to 1 and 5, R2, R3b, R4.
- Status: DESIGN ONLY. No application code changed.
### 2026-12-14 - Rewards R3a: design checked against code (no code changed)
- Verified (user-run): reward 11 failed with vendor code 016 after claim (sandbox designed failure for non-08011111111 numbers); email sent, WhatsApp send_failed 400 (Meta template missing, blocker 0.4).
- Found: SendSaleRewardEmail skips when any emailed event exists; SendSaleRewardWhatsApp skips unless status pending and sent_at null, so a resend would be skipped. RetryRewardDelivery shows the vendor-check-first pattern to reuse.
- Final design: ResendRewardLink resets status to pending and sent_at to null (failed also clears network, product, claimed_at, vendor reference after the vendor check), new token hash and 7-day expiry, link_resent event (no raw token, archived reference), max 3, channel choice, recorder not blocked; email job counts only emailed events newer than the latest link_resent; WhatsApp job unchanged. Unknown, claimed, delivered, cancelled refused.
- Reads requested: policy, controller, show view, ClaimSaleReward, model, STATUS_EXPIRED usage, RetryRewardDeliveryTest.
- Pending: rewards:requery result, end-to-end claim test, env tidy script, caps restore to 1 and 5, R2, R3b, R4, 401/087 "credentials refused" wording.
- Status: DESIGN ONLY. No application code changed.
### 2026-12-14 - Rewards R3a: Resend claim link - VERIFIED (test level)
- User-run: php -l clean (6 files); route rewards.manage.resend registered; view:cache clean. ResendRewardLinkTest 18 passed / 66 assertions; `php artisan test tests/Feature/Rewards tests/Feature/RbacTest.php` 202 passed / 909 assertions.
- Behaviour verified by tests: pending, sent, expired and failed rewards can be resent; failed asks the vendor first (delivered settles and sends nothing, unclear refuses); unknown, claimed, delivered, cancelled refused; new token hash and 7-day expiry, old link dead; max 3; no raw token in events; email job re-sends once per resend; recorder not blocked; permission and detail-page button and hint.
- Not verified: browser (dialog, hint); real email send; WhatsApp resend (Meta template sale_reward_v1 missing, blocker 0.4).
- Next: R2 delivered confirmation email (job dispatched after commit from every delivered settle point, one delivered_emailed event, no token). Reads requested: DeliverReward, SaleRewardLink mailable and view, STATUS_DELIVERED grep, requery command, SendSaleRewardEmailTest.
- Pending: rewards:requery for rewards 4, 6, 7, 8 then resend from the new button; env tidy script; caps back to 1 and 5; R3b; R4; 401/087 wording; commit (R1, R3a, view fixes, EmailViewsCompileTest, log) and push (credential issue).
- Status: R3a VERIFIED at test level. R2 design only. No application code changed.

### 2026-12-14 - TROUBLESHOOT: Rewards resend link shows sent but email not received - DIAGNOSIS STARTED
- User report: ResendRewardLink reports success but the email is not received; new-sale sends arrive.
- Evidence: laravel.log (local) shows no email failures, only WhatsApp 400 "API access blocked" code 200 subcode 5258005 for rewards 12 and 9 (differs from earlier Meta 132001 template-missing note; blocker 0.4 may be wider). QUEUE_CONNECTION=database; MAIL_MAILER=smtp to sandbox.smtp.mailtrap.io.
- Hypotheses (unconfirmed): (1) SendSaleRewardEmail skips silently (customer record email empty vs sale customer_email snapshot, or link_resent guard); (2) queue worker not running; (3) Mailtrap sandbox vs real inbox.
- Reads requested: SendSaleRewardEmail, ResendRewardLink, queue:failed, worker process, jobs count, reward events and customer email for a resent reward. No code changed.
- Queued (not started): delete button for expired rewards; super-admin DB-backed on/off switch for rewards (design first). R2, R3b, R4 deferred.

### 2026-12-14 - TROUBLESHOOT: Rewards resend email not received - ROOT CAUSE CONFIRMED (timing), fix pending verification
- User-run: queue worker PID 249331 started 12:45:38 local; SendSaleRewardEmail.php and ResendRewardLink.php last modified 13:04:39 (+0100). Events are UTC; resends of rewards 9 and 12 happened 16:11-16:17 UTC, after the edit.
- Reward 9 and 12 events: each link_resent is followed only by send_failed (WhatsApp, Meta). No new emailed and no email_failed. Customer emails present on both. Mailtrap receives new-sale emails.
- Root cause: long-running worker kept the pre-R3a SendSaleRewardEmail class in memory, whose guard skips when any emailed event exists; skip is silent and the UI confirms queuing only. Old job code not inspected (inferred part).
- Fix (no code change): php artisan queue:restart, start worker again, resend reward 9 by email, expect a new emailed event after the latest link_resent and a Mailtrap message. For dev consider php artisan queue:listen. Result pending.
- Optional (unapproved): log skip reasons in the job; UI wording queued vs sent.
- Still queued: delete expired rewards button; super-admin DB-backed rewards on/off switch (design first); R2, R3b, R4; caps restore to 1 and 5; WhatsApp "API access blocked" 5258005 plus missing template sale_reward_v1 (blocker 0.4); commit and push.

### 2026-12-14 - TROUBLESHOOT: Rewards resend email - worker restarted, email job now FAILS (exception pending)
- User-run: php artisan queue:restart then queue:work --sleep=1 --tries=3 (18:32 local). SendSaleRewardWhatsApp FAIL (known Meta issue). SendSaleRewardEmail now runs on current code and FAILS on each attempt (RUNNING 18:32:38 / 18:32:54 / 18:33:29, 5-6s each, matching backoff 10s/30s). This confirms the earlier silent skip was the stale worker.
- Exception not yet seen. Reads requested: "Reward email failed" lines in laravel.log; exception column of the latest failed_jobs rows for SendSaleRewardEmail.
- No code changed. Pending: confirm email arrives in Mailtrap after the cause is fixed. Still queued: delete expired rewards button; super-admin DB-backed rewards on/off switch; R2, R3b, R4; caps restore to 1 and 5; Meta WhatsApp blocker 0.4; commit and push.

### 2026-12-14 - TROUBLESHOOT: Rewards resend email - FAILURE CAUSE: local DNS cannot resolve Mailtrap host
- User-run: failed_jobs exception for SendSaleRewardEmail is TransportException "Connection could not be established with host sandbox.smtp.mailtrap.io:2525 ... getaddrinfo failed: Name has no usable address". laravel.log shows the same error at 09:28 for reward 5. The 18:32 attempts are still within the job's retry window; their own exception was not seen (failed() logs only after the last try).
- Conclusion: the silent skip was the stale worker (fixed by restart); the remaining failure is local network/DNS, intermittent (emailed events recorded at 11:03 and 16:09). Not an application bug. WhatsApp jobs at 18:32 failed after 5-10s; cause not confirmed as Meta, could also be DNS.
- Checks requested: getent hosts sandbox.smtp.mailtrap.io, resolv.conf, ping 1.1.1.1, curl mailtrap.io, queue:failed.
- Recovery plan: fix DNS, then queue:retry the SendSaleRewardEmail jobs (avoid spending a resend, max 3 per reward); verify an emailed event after the latest link_resent and a Mailtrap message. Result pending.
- Possible improvement (unapproved): UI wording queued vs sent; show email status on reward detail.
- Still queued: delete expired rewards button; super-admin DB-backed rewards on/off switch; R2, R3b, R4; caps restore to 1 and 5; Meta WhatsApp blocker 0.4; commit and push.

### 2026-12-14 - TROUBLESHOOT: Rewards resend email - RESOLVED (user-reported)
- User reports emails now send after worker restart and DNS fix. Not yet seen in events/Mailtrap by AI. Root causes: stale queue worker (old job class, silent skip) and intermittent local DNS to sandbox.smtp.mailtrap.io. No application code changed. Dev note: restart the worker after job/mail code changes (or use queue:listen).

### 2026-12-14 - Rewards: delete expired rewards + super-admin on/off switch - DESIGN PRESENTED (awaiting approval)
- New requirements: (A) button to delete rewards after expiry; (B) super admin can turn the rewards feature on/off in-app, not only via .env.
- Proposed defaults: soft delete (deleted_at), only unclaimed expired rewards, rewards.manage + reason 10-300 + `deleted` event, per-reward and bulk delete, deleted rewards still count toward phone caps. Switch: DB setting overrides .env default, single RewardsFeature::enabled() helper at every entry point; OFF = no new rewards, no sends/resends, claim page "temporarily unavailable" without consuming the link; claimed/delivering rewards still settle, requery/retry continue; super-admin-only UI with reason and audit. Order: switch first, then delete.
- Unknowns pending reads: how expired is determined, settings table existence, super-admin detection, FK cascades, cap query.
- Reads requested: rewards.enabled call sites, STATUS_EXPIRED usage, CustomerReward model, policy, config/rewards.php, super admin detection, settings/reward migrations, rewards routes, cap logic in EvaluateSaleReward.
- Pending (unchanged): R2, R3b, R4; caps restore to 1 and 5; Meta WhatsApp blocker 0.4; commit and push.

### 2026-12-14 - Rewards S1a: switch foundation - CREATED (validation pending)
- Recon: config('rewards.enabled') read in production only at EvaluateSaleReward:144 and SaleRewardHook:18 (rest are tests). No settings table existed. rewards.settings permission already guards tiers (not used for this switch). Super admin elsewhere = role slug super-admin. STATUS_EXPIRED is never assigned in app/ (grep of app only): expiry appears to be claim_expires_at in the past. Cap query EvaluateSaleReward:257 excludes cancelled/expired; D1 must use withTrashed.
- Created: migration 2026_12_14_190000_create_reward_settings_tables (reward_settings, reward_setting_audits), models RewardSetting and RewardSettingAudit, app/Support/Rewards/RewardsFeature.php (saved value wins, .env default), tests/Feature/Rewards/RewardsFeatureTest.php (4 tests). Not wired anywhere yet; no behaviour change.
- Validation: pending (php -l, php artisan migrate, RewardsFeatureTest). Result to be logged.
- Next: S1b wire the two call sites plus jobs, resend and claim page; super-admin UI, audit, tests. Then D1 delete (soft delete, by claim_expires_at, cap query withTrashed).

### 2026-12-14 - Rewards S1b-1: wire RewardsFeature into existing code - CREATED (validation pending)
- S1a validation result was not received at this point; S1a status still unconfirmed.
- Script scripts/rewards_s1b_wiring.py (all-or-nothing, backups /tmp/*.s1b.bak): EvaluateSaleReward and SaleRewardHook now call RewardsFeature::enabled(); SendSaleRewardWhatsApp and SendSaleRewardEmail return early with a Log::info when off; ResendRewardLink refuses with a validation message when off.
- Test file tests/Feature/Rewards/RewardsSwitchWiringTest.php (3 tests): saved OFF stops claim issuing, saved ON overrides env OFF, queued email does nothing while off and sends when back on. Existing tests unchanged (they set config; helper falls back to config).
- Behaviour decision: a queued send job that fires while OFF is consumed and skipped; pending rewards are resent with the existing Resend button after turning ON.
- Validation: pending (php -l x6, git diff --stat, the two new test files, Rewards suite + RbacTest, queue:restart). Result to be logged.
- Next: S1b-2 claim page "temporarily unavailable" (show and store, link not consumed), super-admin UI card + route + audit, resend-when-off test. Then D1 delete.

### 2026-12-14 - Rewards S1b-1: wire RewardsFeature into existing code - CREATED (validation pending)
- S1a validation result was not received at this point; S1a status still unconfirmed.
- Script scripts/rewards_s1b_wiring.py (all-or-nothing, backups /tmp/*.s1b.bak): EvaluateSaleReward and SaleRewardHook now call RewardsFeature::enabled(); SendSaleRewardWhatsApp and SendSaleRewardEmail return early with a Log::info when off; ResendRewardLink refuses with a validation message when off.
- Test file tests/Feature/Rewards/RewardsSwitchWiringTest.php (3 tests): saved OFF stops claim issuing, saved ON overrides env OFF, queued email does nothing while off and sends when back on. Existing tests unchanged (they set config; helper falls back to config).
- Behaviour decision: a queued send job that fires while OFF is consumed and skipped; pending rewards are resent with the existing Resend button after turning ON.
- Validation: pending (php -l x6, git diff --stat, the two new test files, Rewards suite + RbacTest, queue:restart). Result to be logged.
- Next: S1b-2 claim page "temporarily unavailable" (show and store, link not consumed), super-admin UI card + route + audit, resend-when-off test. Then D1 delete.

### 2026-12-14 - Rewards S1a + S1b-1: switch foundation and wiring - VERIFIED (test level)
- User-run: php -l clean on the 5 edited files and the new test; RewardsFeatureTest 4 passed; RewardsSwitchWiringTest 3 passed; `php artisan test tests/Feature/Rewards tests/Feature/RbacTest.php` 209 passed / 925 assertions; queue:restart sent (worker must be started again).
- Local DB migration of reward_settings / reward_setting_audits not confirmed in output (check: php artisan migrate:status | grep reward_setting). RewardsFeature falls back to the .env default if the table is missing.
- git diff --stat also shows scripts/build-release.sh and earlier R1/R3a files uncommitted; build-release.sh not touched by this work, review before the pending commit.
- Next: S1b-2 backend + claim guard (below), then S1b-3 toggle card UI, then D1 delete.

### 2026-12-14 - Rewards S1b-2: switch backend and public claim guard - CREATED (validation pending)
- New: app/Actions/Rewards/SetRewardsEnabled.php (super-admin role only, active user, reason 10-300, refuses no-change, writes reward_settings row + reward_setting_audits row in a transaction); resources/views/rewards/claim/unavailable.blade.php; tests/Feature/Rewards/RewardsSwitchBackendTest.php (6 tests); scripts/rewards_s1b2_backend.py (all-or-nothing, backups /tmp/*.s1b2.bak).
- Modified by script: CustomerRewardPolicy::switchFeature; RewardAdminController::switchFeature (errors prefixed switch_, reopen rewards-switch, redirect to rewards.manage.index); route POST /rewards/switch (rewards.manage.switch, throttle 10/min); PublicRewardClaimController show/store return 503 unavailable page while OFF before reading or changing anything (link not consumed); status page intentionally unguarded.
- Design notes: DeliverReward, RequeryRewards, RetryRewardDelivery and ClaimSaleReward do not read the switch, so claimed/delivering rewards still settle while OFF (confirmed by grep after validation).
- Validation: pending (php -l x6, view:cache, route:list, RewardsSwitchBackendTest, Rewards suite + RbacTest expecting 215 passed, RewardsFeature grep, queue:restart + restart worker). Result to be logged.
- Next: S1b-3 toggle card + dialog on rewards manage index (super admin only); then D1 delete expired rewards.

### 2026-12-15 - Rewards S1b-2: switch backend and public claim guard - VERIFIED (test level)
- User-run: scripts/rewards_s1b2_backend.py applied 4 edits (CustomerRewardPolicy::switchFeature, RewardAdminController::switchFeature, PublicRewardClaimController guard on show/store + unavailable(), route POST /rewards/switch rewards.manage.switch); tests/Feature/Rewards/RewardsSwitchBackendTest.php created (6 tests); unavailable.blade.php present. php -l clean (4 files); view:cache clean; route:list shows POST rewards/switch.
- Tests: RewardsSwitchBackendTest 6 passed / 37 assertions; `php artisan test tests/Feature/Rewards tests/Feature/RbacTest.php` 215 passed / 962 assertions. queue:restart sent (worker must be started again).
- Behaviour verified by tests: claim show/store return 503 unavailable while OFF and the link survives (token hash kept, no claimed event, works again when ON); resend refused while OFF; super admin can switch off/on with audit rows (old/new/actor/reason); non-super-admin and inactive super admin refused; short reason and no-change refused; route forbidden to managers, redirects for super admin, rejects bad value with 422.
- Not verified: browser view of the unavailable page; claim flow end to end with the real worker. No UI exists yet, so the switch cannot be used from the app until S1b-3.
- Next: S1b-3 toggle card + dialog on rewards.manage.index (super admin only), then D1 delete expired rewards. Pending (unchanged): R2, R3b, R4; caps restore to 1 and 5; Meta WhatsApp blocker 0.4; commit and push (review scripts/build-release.sh change first).

### 2026-12-15 - Rewards S1b-3: super-admin switch card - VERIFIED (test level)
- User-run: scripts/rewards_s1b3_card.py applied 2 edits (RewardAdminController::index passes canSwitch and rewardsOn; rewards/manage/index.blade.php gets state pill, super-admin Switch on/off button and dialog). RewardsSwitchCardTest created (5 tests). php -l clean; view:cache clean.
- Tests: RewardsSwitchCardTest 5 passed / 28 assertions; `php artisan test tests/Feature/Rewards tests/Feature/RbacTest.php` 220 passed / 990 assertions.
- Not verified: browser check (dialog open/close, pill, reopen on error), Resend and Retry dialogs, unavailable page in a browser.

### 2026-12-15 - Rewards R5: no claim for a returned sale - DESIGN PRESENTED (awaiting reads and approval)
- New requirement (user): the customer must not be able to claim a reward for a returned sale. Priority above D1 (correctness/money).
- Suspected gaps (INFERRED): SaleRewardHook returns early while OFF so returns are not applied to existing rewards (live link survives switch ON); hook exceptions are swallowed; unknown whether ClaimSaleReward re-checks the sale.
- Proposed: (A) claim-time re-check inside the claim transaction reusing EvaluateSaleReward's return logic (full return cancels with event and reason and shows the generic invalid page; partial lowers as today; none proceeds); (B) hook keeps processing returns for existing rewards while OFF, creating none. Claimed/delivering rewards keep the existing review-flag behaviour.
- Reads requested: ClaimSaleReward, EvaluateSaleReward, SaleRewardHook call sites, RecordSaleReturn, SaleRewardHookTest.
- Pending (unchanged): D1 delete expired rewards; R2, R3b, R4; caps restore to 1 and 5; Meta WhatsApp blocker 0.4; commit and push (review scripts/build-release.sh first).

### 2026-12-15 - Rewards R5: no claim for a returned sale - DESIGN FINAL (reads received, awaiting approval)
- Confirmed from code: ClaimSaleReward checks only status + expiry (never the sale or returns); SaleRewardHook exits before doing anything while OFF (sale, payment and return all enter through it: RecordStockSale:352, RecordStockSalePayment:117, RecordSaleReturn:283), so returns while OFF are never applied; hook swallows exceptions (link stays live); EvaluateSaleReward::revisit already cancels/lowers unclaimed rewards (net below tier) and only flags claimed ones.
- Design: (A) claim-time check: probe reward by token hash without lock, run EvaluateSaleReward for its sale (lock order sale then reward, same as elsewhere, avoids deadlock), re-lock reward by id+hash, claim only if usable; cancelled reward has its hash cleared so claim returns null = generic invalid page; partial return lowers and the claim proceeds at the lowered amount; if the check errors the claim errors (nothing claimed, link intact). (B) claim page runs the same check (idempotent write on GET; drop with IMPROVE). (C) hook keeps processing sales that already have a reward while OFF, creates none. Claimed/delivering rewards stay flag-only.
- Files: ClaimSaleReward.php, SaleRewardHook.php, PublicRewardClaimController.php, new test file (8 planned tests). Risks: existing claim tests that hand-edit tier_min_amount; unknown whether a sale can be cancelled without return rows (read pending). Out of scope: recovering already-delivered airtime.

### 2026-12-15 - R6 Sale receipts (standalone, independent of rewards) - REQUIREMENT ADDED, DESIGN PRESENTED (awaiting reads and approval)
- User requirement: receipt must still be sendable to the customer when rewards are OFF (if selected); the generated receipt also goes to the store coordinator; a Generate receipt button on every sale incl. walk-in customers; receipt downloadable as PDF with logo and letterhead like the sales report PDF.
- Assumptions to confirm: "selected" = Send receipt to customer checkbox at sale recording; walk-ins get PDF download plus optional one-off email; coordinator copy = email with PDF to the store's active coordinators whenever a receipt is generated (skipped when the coordinator generated it); email only now (WhatsApp blocked by Meta); content follows the existing public receipt rules (no staff phone, no cost prices, masked customer phone, returns and net total).
- Proposed: shared letterhead partial + PDF renderer (same library as sales report), Generate receipt action, queued email job + mailable, staff download and send routes, signed public PDF link, append-only receipt-sends table (sale, recipient type, masked address, sender, status). Does not read RewardsFeature. Build order R6a download + button, R6b customer + coordinator email + audit table, R6c checkbox on sale form, R6d public PDF link.
- Reads requested: composer.json PDF library, existing PDF code, receipt routes and files, SaleReceiptUrl, logo folder, coordinator identification (models, RbacSeeder).
- Order of work: R5, then R6, then D1 (delete expired rewards). Pending (unchanged): R2, R3b, R4; caps restore to 1 and 5; Meta WhatsApp blocker 0.4; commit and push (review scripts/build-release.sh first). S1b-3 browser check still unverified.

### 2026-12-15 - Rewards R5-1: claim-time return check and hook fix - SCRIPT SUPPLIED (not yet run or verified)
- Recon (user-run): reward_settings migration Ran (S1a confirmed). ClaimSaleReward checked only status and expiry; SaleRewardHook returned before registering while OFF, so returns during OFF were never applied. No sale void path found in grep (INFERRED: returns are the only reversal). Stray untracked a.out, do not stage; scripts/build-release.sh still modified and unreviewed.
- scripts/rewards_r5_claim_guard.py (all-or-nothing, backups /tmp/*.r5.bak): ClaimSaleReward::recheck runs EvaluateSaleReward for the reward's sale before the claim transaction (full return cancels, partial lowers); claim page show() calls it and fails closed to the generic invalid page on error; SaleRewardHook now decides after commit and, while OFF, still evaluates sales that already have a reward (creates none).
- Not built: R5-2 tests (fixtures read pending). Results pending.

### 2026-12-15 - Rewards R5-1: claim-time return check - VERIFIED (test level); R5-2 tests - SCRIPT SUPPLIED
- R5-1 applied (user-run): `php artisan test tests/Feature/Rewards tests/Feature/RbacTest.php` 220 passed / 990 assertions after the change (no regression). Script output and php -l were not seen. queue:restart sent (worker must be started again).
- R5-2: tests/Feature/Rewards/RewardClaimReturnGuardTest.php (7 tests): full return missed by the hook cannot be claimed (POST and GET, reward cancelled, hash cleared, no claimed event, no delivery job); partial return claims at the lowered amount (400 to 300); return while OFF still cancels an unclaimed reward; a new sale while OFF creates no reward; a failing recheck fails closed (page invalid; POST throws, nothing claimed, link intact). A missed hook is simulated by restoring a reward snapshot after the return. Results pending (expected 227 passed).
- Not verified: browser; a real return followed by a claim attempt with the worker running. Known limit: the claim page GET runs an idempotent evaluation write (drop with IMPROVE if unwanted). Already claimed or delivering rewards stay flag-only; delivered airtime is not recovered.
- Housekeeping: stray untracked a.out (do not stage); scripts/build-release.sh change still unreviewed.

### 2026-12-15 - Rewards R5-2: guard tests - 1 failure diagnosed (test helper), fix scripted
- User-run: RewardClaimReturnGuardTest 6 passed / 1 failed; `tests/Feature/Rewards` + RbacTest 226 passed / 1 failed / 1011 assertions; `tests/Feature/Stores tests/Feature/Stock --filter="Return|Sale"` 174 passed / 635 assertions (no regression from the SaleRewardHook change).
- Cause: simulateMissedEvaluation used forceFill()->save() against a stale model copy, so the restore wrote nothing. The failing sanity assertion (line 76) exposed it; tests 2 and 3 had passed vacuously (hook had already applied the return). Application behaviour not shown to be wrong.
- Fix: scripts/rewards_r5_testfix.py (backup /tmp/RewardClaimReturnGuardTest.php.r5fix.bak): snapshot holds raw DB values, restore uses a query-builder update, and the helper asserts the restore (status, hash, amount). Result pending (expected 227 passed).
- Not verified: browser; real return then claim attempt with the worker running.

### 2026-12-15 - Rewards R5-2: second test-helper fix (amount format)
- User-run after the first fix: RewardClaimReturnGuardTest 4 passed / 3 failed; Rewards + RbacTest 224 passed / 3 failed / 1012 assertions. The restore itself worked (status and hash assertions passed); the new amount assertion compared a raw DB value ('200') with the decimal-cast model value ('200.00').
- Fix: scripts/rewards_r5_testfix2.py (backup /tmp/RewardClaimReturnGuardTest.php.r5fix2.bak) compares amounts with bccomp. Test-only; no application change. Result pending (expected 227 passed). Tests 2 and 3 only truly exercise the guard once this passes.

### 2026-12-15 - Rewards R5: no claim for a returned sale - VERIFIED (test level)
- User-run: RewardClaimReturnGuardTest 7 passed / 37 assertions; `php artisan test tests/Feature/Rewards tests/Feature/RbacTest.php` 227 passed / 1027 assertions; Stores and Stock --filter="Return|Sale" 174 passed / 635 assertions (earlier run, hook change).
- Behaviour verified: a fully returned sale is refused on the claim page and the claim POST even when the hook missed the return (reward cancelled, hash cleared, no claimed event, no delivery job); a partial return claims at the lowered amount (400 to 300); a return made while rewards are OFF still cancels an unclaimed reward; a new sale while OFF creates no reward; a failing recheck fails closed (page shows invalid, POST claims nothing and keeps the link).
- Not verified: browser; a real return then claim attempt with the worker running. Claim page GET runs an idempotent evaluation write (IMPROVE if unwanted). Claimed or delivering rewards stay flag-only; delivered airtime is not recovered.
- Uncommitted: R1, R3a, S1a-S1b-3, R5, email view fixes, EmailViewsCompileTest, log. Stage by name; exclude a.out and scripts/build-release.sh (unreviewed).
- Next: R6 sale receipts (reads requested).

### 2026-12-15 - R6a Sale receipt PDF and Generate receipt button - SCRIPT SUPPLIED (not yet run or verified)
- Reads (user-run) confirmed the salePdf pattern, the stores.sales.* route group, the per-sale dialog include and the details-dialog button anchor. Design approved with the defaults (walk-in email box, coordinator copy except self, staff download locked, emailed PDF unlocked).
- scripts/r6a_receipt_pdf.py (all-or-nothing, backups /tmp/*.r6a.bak): SaleReceipt::forSale (statement data plus returned and net; no phone, no payment references); stores/sales/pdf/receipt view with the letterhead; StoreSalesController::receiptPdf (authorizeStoreAccess, lock password, store check 404); route POST stores/{store}/sales/{sale}/receipt (stores.sales.sale.receipt); Generate receipt button (data-sale-receipt-button) in the sale details dialog and a pdf-receipt-sale-{id} lock dialog per sale; tests/Feature/Stores/SaleReceiptPdfTest (8). Independent of RewardsFeature.
- Not built: email and coordinator copy (R6b), audit table sale_receipt_events (R6b; downloads are not logged yet), sale-form checkbox (R6c), signed public PDF link (R6d). Results pending.
- Not verified: browser (button placement at 360 px, dialog, PDF content). Test borrows Tests\Feature\Rewards\Concerns\BuildsRewardWorld.

### 2026-12-15 - R6a CHANGE CONTROL: receipt is a plain download (no password) - SCRIPT SUPPLIED (not yet run or verified)
- Decision (user): the receipt PDF needs no password; it only needs to be downloadable. Supersedes the locked-download default in the R6 design and the first R6a script. The other four PDFs stay locked. The emailed receipt (R6b) stays unlocked.
- scripts/r6a_receipt_plain.py (all-or-nothing, backups /tmp/*.r6a2.bak; handles both states: fresh apply, or conversion if the locked version was already applied): receiptPdf now authorizeStoreAccess plus the store check (404) and downloads directly with Cache-Control no-store; route changed to GET stores/{store}/sales/{sale}/receipt (stores.sales.sale.receipt); the lock dialog is removed; Generate receipt is a plain link (data-sale-receipt-button) in the sale details dialog; SaleReceiptPdfTest rewritten (8 tests: customer-safe net data, view with and without returns, unlocked download with rewards OFF, guest and outsider refused, other store's sale 404, POST gets 405, sales page link).
- Not built: email and coordinator copy (R6b), sale_receipt_events audit table (R6b; downloads not logged yet), sale-form checkbox (R6c), signed public PDF link (R6d). Results pending. Not verified: browser (button at 360 px, PDF content).

### 2026-12-15 - R6b-1 Receipt email backend - SCRIPT SUPPLIED (not yet run or verified)
- Decision (user): the coordinator gets a copy only when a receipt is emailed, never on a plain download.
- Reads (user-run): mail rate limiter exists (30/min); reward tables use dateTime columns, restrictOnDelete keys and an append-only event model (patterns copied). R6a own-test result (8 expected) still unconfirmed; R6b-1 depends on SaleReceipt and the receipt view.
- scripts/r6b_receipt_email.py (creates only; aborts if R6a files are missing or any target exists): migration 2026_12_15_100000 sale_receipt_events (stock_sale_id restrict, event_type, recipient_type, recipient_masked, actor_id, details json, created_at); SaleReceiptEvent (append-only, maskEmail); SaleReceiptMail (PDF attached, signed receipt link, copy wording); SendSaleReceiptEmail (queued, encrypted, rate-limited mail, tries 5; builds the PDF at send time; records sent or failed with a masked address); SendSaleReceipt action (typed address else sale customer_email, valid email required, caps 5 customer sends and 3 coordinator copies per sale under a row lock, coordinator copy skipped when the sender is the coordinator, no email, same address or at the cap); emails/receipts/sale-receipt view; tests/Feature/Stock/SendSaleReceiptTest (11). Independent of RewardsFeature.
- Not built: Email receipt button and dialog (R6b-2), sale-form option (R6c), public PDF link (R6d). Results pending.
- Deploy: run migrate on every environment; restart the queue worker after job code changes.

### 2026-12-15 - R6b-2 Email receipt UI - APPLIED; 7 of 8 tests pass; 1 diagnosed as unproven, test made self-diagnosing
- User-run: scripts/r6b2_receipt_email_ui.py applied (partial, test, controller, route, results view; php -l clean); routes registered: GET stores.sales.sale.receipt, POST stores.sales.sale.receipt.email; view:cache clean. SaleReceiptEmailHttpTest 7 passed / 1 failed; `tests/Feature/Stores tests/Feature/Stock --filter="Sale|Pdf|Receipt|Icon"` 212 passed / 1 failed / 839 assertions (the same test), so no regression.
- Failing: "a bad address reopens the dialog with the error and queues nothing" (final assertion: the sales page lacks "Enter a valid email address."). The session error and receipt_dialog flash assertions passed. Root cause not proven (HTML output truncated).
- scripts/r6b2_testfix.py (backup /tmp/SaleReceiptEmailHttpTest.php.r6b2fix.bak): asserts the exact message in the session, then the page, and prints the dialog region on failure. Result pending. No application code changed.
- Not verified: real send to Mailtrap with the worker running; coordinator copy in an inbox; browser (nested dialog, button row at 360 px).
### 2026-12-15 - R6b-2 Email receipt UI - testfix script wrong; reverting (diagnosis continues)
- User-run: scripts/r6b2_testfix.py applied but my edit called $this->assertSessionHasErrors(), which exists only on the response; test now errors "Call to undefined method". Test-only mistake, no application change. Reverting from /tmp/SaleReceiptEmailHttpTest.php.r6b2fix.bak (expected: back to 7 passed / 1 failed).
- Original failure unchanged: sales page lacks "Enter a valid email address." after a bad address; session error and receipt_dialog flash assertions pass. Root cause UNPROVEN: candidates are a named error bag in the partial/controller, or stray shell text from the garbled terminal echo inside receipt-email.blade.php (grep pending).
- Reads requested: stray-text grep, partial, StoreSalesController::receiptEmail, test lines 70-100, include in results.blade.php.
- Not verified: real send to Mailtrap, coordinator copy in an inbox, browser (nested dialog, 360 px).
### 2026-12-15 - R6b-2 test failure: controller path cleared; test rewritten to follow the redirect
- User-run reads: index() uses the non-AJAX view branch for page requests; the AJAX branch (lines 120, 187) is not involved. Test helpers url() and back() are plain route helpers. No code replaces $errors.
- Hypothesis (INFERRED): the separate get() after post() plus the earlier session('errors') read in my diagnostic made the page lose the error bag. Not proven.
- scripts/r6b2_final.py (test only; starts from /tmp/SaleReceiptEmailHttpTest.php.r6b2fix.bak, removing all diagnostic code; backup of the diagnostic version /tmp/SaleReceiptEmailHttpTest.php.r6bfinal.bak): the bad-address test now posts with followingRedirects() and asserts the page shows the message and the reopened dialog id. Result pending (expected 8 passed). If it still fails, the app drops $errors in the partial and the middleware order will be read next.
- No application code changed. Stray /tmp/r6b2_diag.txt can be deleted.
- Not verified: real send to Mailtrap, coordinator copy in an inbox, browser (nested dialog, 360 px).
### 2026-12-15 - R6b-2 Email receipt UI - VERIFIED (test level)
- User-run: scripts/r6b2_final.py (test only; rebuilt from /tmp/SaleReceiptEmailHttpTest.php.r6b2fix.bak, diagnostic code removed; backup of the diagnostic version /tmp/SaleReceiptEmailHttpTest.php.r6bfinal.bak). The bad-address test now posts with followingRedirects() and asserts the message and the reopened dialog id. SaleReceiptEmailHttpTest: 8 passed / 30 assertions.
- Diagnosis record: controller emailReceipt and SendSaleReceipt validation were correct by reading; session held the message; the partial was clean. A separate get() after post() lost the error bag in the earlier test; the reason is NOT proven. The earlier "real defect" claim was withdrawn. No application code changed in this troubleshoot.
- Earlier wider run: Stores + Stock --filter="Sale|Pdf|Receipt|Icon" 212 passed / 1 failed (this test) before the fix; combined re-run pending.
- Not verified: real send to Mailtrap with the worker running, coordinator copy in an inbox, browser (nested dialog, button row at 360 px).
- Uncommitted: R1, R3a, S1a-S1b-3, R5, R6a, R6b-1, R6b-2, email view fixes, EmailViewsCompileTest, log. Stage by name; exclude a.out, scripts/ and scripts/build-release.sh (unreviewed).
- Next: R6c (receipt option on the sale form). Design presented with defaults; reads requested (controller store, RecordStockSale validation and return, sale form customer area, existing create test). Pending (unchanged): R6d signed public PDF link; D1 delete expired rewards; R2, R3b, R4; caps restore to 1 and 5; Meta WhatsApp blocker 0.4; commit and push (credential issue).
### 2026-12-15 - R6c CANCELLED (change control); R6d pending confirmation
- Decision (user): no receipt option on the sale form; staff will send the downloaded receipt to the customer manually. Reason: keep the platform simple.
- scripts/r6c_sale_receipt_option.py was supplied but never run (no application change). Backups, if it was run by mistake: /tmp/StoreSalesController.php.r6c.bak, /tmp/create.blade.php.r6c.bak. Check supplied: SaleReceiptOnSaleTest.php absent and send_receipt count 0 in the controller and create view.
- R6a (plain PDF download) and R6b (Email receipt dialog) stay as verified. R6d (signed public PDF link) proposed for cancellation, awaiting confirmation.
- Remaining: commit (stage by name; exclude a.out, scripts/, scripts/build-release.sh) and push (credential issue); D1 delete expired rewards; R2, R3b, R4; restore reward caps to 1 and 5; Meta WhatsApp blocker 0.4; browser checks outstanding.
### 2026-12-15 - Stock "Back to Store" fix - VERIFIED (test level)
- User-run: `php artisan test tests/Feature/Stock tests/Feature/Stores --filter="StockIndex|StockItem|Dashboard"` tail 56 passed / 230 assertions (only the tail was seen; StockIndexBackLinkTest not seen by name). backUrl(): own store for an active coordinator or assistant assignment, else the viewed store, else stores.index or dashboard.
- Not verified: admin who is also a coordinator, assistant, browser.

### 2026-12-15 - Sale form customer search - SCRIPT SUPPLIED (not yet run or verified)
- scripts/customer_search.py (all-or-nothing; backup /tmp/create.blade.php.search.bak): search input (data-customer-search, customers as JSON with name, phone, alternate phone, email) above the customer select; JS rebuilds the select (Walk-in and the selected customer always kept; phone match ignores spaces, dashes, leading 0 and 234; match count line); customer_id stays the submitted value; draft restore runs with the full list. No controller, route or migration change. tests/Feature/Stores/SaleCustomerSearchTest (1, markup and data only). Results pending.
- Not verified: tests, browser (filtering, phone formats, draft restore, 360 px). Client-side only; move server-side if a store reaches thousands of customers.
- Remaining: R6d proposed cancelled (awaiting confirmation); D1 delete expired rewards; R2, R3b, R4; restore reward caps to 1 and 5; Meta WhatsApp blocker 0.4; commit (stage by name; exclude a.out, scripts/, scripts/build-release.sh) and push (credential issue).

### 2026-12-15 - Commit prepared and made; push to origin
- Pre-commit review (user-run): secret scan on changed and untracked files found no matches; a.out is empty and never staged. Unlogged view changes (quotations x7, receipts/show, claim done and invalid, manage report and tiers) are restyles by diff (INFERRED presentation-only; suite green with them present). Full suite on this tree: 2694 passed / 0 failed.
- Commits (HEAD was 03ea789): A rewards switch, claim return guard, resend link, status page, sale receipts (PDF and email), sales page and stock fixes, migrations 2026_12_14_190000 and 2026_12_15_100000; B quotations restyle; C build-release.sh SHA-256 output with trailing newline restored (bash -n clean); D this log. Hashes: see git log.
- Push: HTTPS remote with a personal access token as the password; credential never pasted in chat.
- Not verified: browser checks; real WhatsApp send (Meta blocker 0.4, template sale_reward_v2 design pending); production .env.
- Before deploy: restore REWARDS_CAP_PER_DAY=1 and REWARDS_CAP_PER_30_DAYS=5; set VTpass live keys only on the server; run migrate, RbacSeeder and rewards:seed-tiers; start queue worker; add schedule:run cron.

### 2026-12-15 - REQUEST: sale form stock list ordered by last updated - SCOPE LOGGED (design only, reads requested)
- User request: on the sale page, list the stocks properly by last updated, and apply the same order in the item options.
- Default (unconfirmed): "last updated" = stock_levels.updated_at, newest first; applies to the stock list feeding the sale form item selects. Only the order changes; which items are listed, validation and RecordStockSale are unchanged. Sale drafts save item ids, so they are unaffected.
- Reads requested: StoreSalesController::create, the item select and options in create.blade.php, timestamp columns on stock_levels and stock_items, any tests asserting option order. Also the R6c reads.
- Pending: R6b-2 last test (scripts/r6b2_testfix.py result), manual Mailtrap send, R6c, D1, R2, R3b, R4; caps back to 1 and 5; Meta blocker 0.4; commit and push (stage by name; exclude a.out and scripts/build-release.sh).
- Status: DESIGN ONLY. No code changed.

### 2026-12-15 - Sale form: stock list ordered by last updated - SCRIPT SUPPLIED (not yet run or verified)
- Reads (user-run): StoreSalesController::create ordered stock levels by stock_item_id; stock_levels has updated_at; the select options loop over $stockLevels; no existing test asserts option order. RecordStockSale reads only $validated, so extra request keys are ignored (settles the R6c risk).
- Default applied (user did not specify): "last updated" = stock_levels.updated_at, newest first, higher id first on a tie. Only the order changes; which items are listed, prices, quantities and validation are unchanged.
- scripts/sale_form_stock_order.py (backup /tmp/StoreSalesController.php.stockorder.bak): orderByDesc('updated_at') then orderByDesc('id'); tests/Feature/Stock/SaleFormStockOrderTest (3: order, an updated item moves to the top, tie-break). Prints the $stockLevels lines in the view so the JS options source can be confirmed. Results pending.
- Limit: ordering follows stock_levels.updated_at; a stock operation that changes quantity without touching it would not move the item (check by restocking or selling in the browser).
- Pending: R6b-2 last test (scripts/r6b2_testfix.py result), manual Mailtrap send, R6c, D1, R2, R3b, R4; caps back to 1 and 5; Meta blocker 0.4; commit and push.

### 2026-12-15 - Rewards: CHANGE CONTROL - airtime vendor VTpass -> Flutterwave - DESIGN PRESENTED (awaiting approval)
- Decision (user): customers' reward claims are delivered through Flutterwave; test keys saved in local .env (FLUTERWAVE_* spelling, one T, to be confirmed or renamed).
- Plan: FlutterwaveAirtimeVendor behind the existing vendor interface, config block, AirtimeVendors registration, Http::fake mapping tests, read-only biller check command. VTpass class kept dormant. Never-rebuy rule, requery polling and number-on-record rule unchanged.
- Flutterwave Bills API details UNCONFIRMED (endpoints, biller codes, status values, test-mode support, live IP rules); to be taken from the docs.
- Risks: rewards with VTpass references need VTpass requery; float moves to the Flutterwave wallet; test mode may not simulate airtime.
- Reads requested: interface, VendorResult, AirtimeVendors, VtpassAirtimeVendor, VendorReference, config/rewards.php, RequeryRewards, DeliverReward vendor call, VtpassAirtimeVendorTest, local reward statuses.
- Status: DESIGN ONLY. No application code changed.
### 2026-12-15 - Rewards: Flutterwave F1 - docs reviewed, mapping design presented (awaiting approval)
- Reads received (user-run): AirtimeVendor (purchase, query), VendorResult (delivered, failed, unknown with code and details), AirtimeVendors (match on rewards.vendor; vtpass arm and production sandbox guard), VendorReference (Lagos YYYYMMDDHHmm prefix + OYR + id + random), VtpassAirtimeVendor, config/rewards.php (vendor, vtpass block), RequeryRewards and DeliverReward (vendor-agnostic). Local rewards by status: delivered 4, failed 1, pending 4, unknown 4. config('rewards.vendor') = vtpass. F0 env rename result not reported.
- Flutterwave docs (developer.flutterwave.com): pay via POST /v3/billers/{biller_code}/items/{item_code}/payment (country, customer_id = phone, amount, optional reference); bearer secret key; status via GET /v3/bills/{reference}?verbose; pay response is pending first, final result by webhook or poll; payments come from the Flutterwave wallet; example MTN/9mobile/Airtel biller BIL099 item AT099 (examples only, Glo unknown).
- UNCONFIRMED: status strings, whether status accepts our reference or only tx_ref, test-mode airtime support, error bodies, live IP rules.
- Design: unclear = unknown (requery, never rebuy); 401/403 = failed plus admin alert; Reversed = failed plus review flag; not found = unknown for 10 minutes then failed; undocumented refusals map to unknown until real bodies are seen. VendorReference unchanged. VtpassAirtimeVendor stays dormant.
- Plan: F2 read-only discovery script; F3 one sandbox probe; F4 vendor class, config, AirtimeVendors arm, tests, check command; F5 store tx_ref if needed; F6 go-live (funded wallet, low-balance alert, live key on server only, one live test).
- Risk: 4 unknown local rewards carry VTpass references; dev data only.
- Status: DESIGN ONLY. No application code changed.
### 2026-12-15 - Rewards: Flutterwave F2 - read-only discovery script SUPPLIED (not yet run)
- Decisions (user): mapping principle approved (unclear = unknown, never rebuy, Reversed flags for review); the 4 unknown local rewards (VTpass references, dev data) will be marked failed later through a review step; F3 may make one 100-naira sandbox purchase to a number supplied by the user (passed to the script as an argument, not pasted in chat).
- scripts/flw_discover.py (stdlib only, GET only, key never printed, prints key mode TEST/LIVE): lists airtime billers and airtime items (biller_code, item_code, min, max, fee) from GET /v3/bills/AIRTIME/billers?country=NG and GET /v3/billers/{code}/items. Falls back to FLUTERWAVE_ old spelling if the F0 rename was not applied. Nothing is purchased.
- Open questions to answer from the output: item and biller codes per network (Glo unknown), whether one item serves all networks (network picked by number prefix), minimum and maximum amounts.
- Next: F3 sandbox probe script (one purchase, status lookups by our reference and by tx_ref, raw bodies with secrets masked), after the codes are known.
- Status: SCRIPT SUPPLIED, NOT VERIFIED. No application code changed.
### 2026-12-15 - Rewards: Flutterwave F2 - first discovery run: IP whitelisting required (user-run)
- Output: key mode TEST. Airtime billers call returned HTTP 0 (URLError, likely transient local network/DNS, no Flutterwave reply). Items call for BIL099 returned HTTP 400 {"status":"error","message":"Please enable IP Whitelisting to access this service"}. Nothing purchased.
- Finding: Flutterwave bill services require the caller's public IP to be whitelisted, including with test keys. Dev machine IP must be whitelisted now; production server needs a static whitelisted IP (add to F6 go-live checklist). A changing dev IP will cause the same error later.
- Mapping addition (to build in F4): HTTP 400 with an IP-whitelisting message = failed ("server IP not whitelisted at Flutterwave") plus admin alert; no purchase was made. Other refusal bodies stay unknown until F3.
- Actions (user): get public IP, whitelist it in the Flutterwave dashboard (test mode), rerun scripts/flw_discover.py and paste output.
- Not verified: biller and item codes, Glo coverage, min/max amounts.
- Status: BLOCKED ON USER ACTION. No application code changed.
### 2026-12-15 - Rewards: Flutterwave F2 VERIFIED (discovery); F3 probe script SUPPLIED (not yet run)
- F2 verified (user-run, key mode TEST): after IP whitelisting, airtime billers HTTP 200: MTN BIL099 / item AT099; Airtel BIL100 / AT100; Glo BIL102 / AT102 (AT133 also listed, purpose unknown); 9mobile BIL103 / AT103 (AT134 also listed, purpose unknown). Each network has its own biller. amount=0 on all items (free amount); min and max not returned. Earlier URLError was transient.
- F3: scripts/flw_probe.py (stdlib only; refuses a non-TEST key; refuses without --yes; one purchase call, never retried; amount 50-500, default 100; JSON body country NG, customer_id local phone, amount, reference with Lagos YYYYMMDDHHmm prefix; then status lookups by our reference and by tx_ref at 0, 10 and 20 seconds with verbose=1; key and phone masked in all output; --query-only REF [TX_REF] mode; saves the reference to /tmp/flw_probe_last.json). Phone number supplied as a command-line argument, not in chat.
- Questions it answers: pay response shape, whether status accepts our reference or only tx_ref, status strings, test-mode behaviour, refusal bodies.
- Not built: application code, tests, .env.example (F4). F5 (store tx_ref) only if lookup by our reference fails. F6 go-live must include the production server's static IP whitelisted at Flutterwave and a funded wallet.
- Deferred (user decision): mark the 4 unknown local rewards failed through a review step.
- Status: SCRIPT SUPPLIED, NOT VERIFIED. No application code changed.

### 2026-12-18 - Rewards: Flutterwave F3 probe run - wallet empty (user-run)
- scripts/flw_probe.py run (key mode TEST, mtn BIL099/AT099, amount 100, one purchase attempt, reference 202612181948OYRPROBE8O7BZB). Purchase returned HTTP 400 {"status":"error","message":"Insufficient funds in your wallet","data":null}. Status lookups by our reference at 0, 10 and 20 seconds returned the same 400. No purchase was made.
- Verified: key, IP whitelist and request shape are accepted (the call reached the wallet check).
- Not learned: pay response shape, status strings, whether status accepts our reference or only tx_ref, test-mode airtime behaviour.
- Mapping addition for F4: "Insufficient funds in your wallet" = failed (definitive refusal, no purchase) plus admin alert; matched on message text like the IP-whitelist 400.
- Next: fund the test wallet (if the dashboard allows) and re-run the probe, or build F4 with conservative mapping (unclear = unknown, never rebuy). Awaiting user choice.
- Status: F3 INCOMPLETE. No application code changed.
### 2026-12-18 - Rewards: per-reward vendor tracking - SCRIPT SUPPLIED (not yet run or verified)
- Decision (user): track the vendor used for each purchase so requery goes to the right vendor. Supersedes the reference-marker design (F/V after OYR), which is dropped; VendorReference and RewardReferenceTest unchanged.
- Base URL fix verified earlier: FlutterwaveAirtimeVendorTest 17 passed / 35 assertions.
- scripts/vendor_tracking.py (all-or-nothing, backups /tmp/*.vendortrack.bak): migration 2026_12_18_100000 adds customer_rewards.vendor (varchar 20, nullable) and backfills rows with a vendor_reference as vtpass; AirtimeVendors::activeName() and ::for($vendor) (legacy empty = vtpass; a container-bound vendor still wins; unconfigured vendor throws); DeliverReward records vendor when it creates a reference, keeps the recorded vendor when a reference exists, and buys through the recorded vendor; RequeryRewards, RetryRewardDelivery and ResendRewardLink query the recorded vendor inside their existing try/catch (a throw = unknown, never failed, so no rebuy); RewardVendorTrackingTest (4).
- Not done: end-to-end routing tests using the reward fixtures (reads of DeliverRewardTest pending); funded Flutterwave probe; biller check command; F5; go-live.
- Deploy: run migrate on every environment before the code.
- Status: IMPLEMENTED, NOT VERIFIED.
### 2026-12-18 - Rewards: vendor routing tests - SCRIPT SUPPLIED (not yet run or verified)
- scripts/vendor_routing_tests.py (creates only; aborts if the file exists; php -l): tests/Feature/Rewards/RewardVendorRoutingTest (5) with no bound fake, Http::fake for both vendors: new purchase records and uses the active vendor; vtpass-recorded reward requeried at VTpass while config=flutterwave; flutterwave-recorded reward requeried at Flutterwave while config=vtpass; legacy reward (no vendor) goes to VTpass; unconfigured recorded vendor stays unknown with no HTTP call.
- Not covered: RetryRewardDelivery and ResendRewardLink routing (signatures unseen).
- No application code changed. Result pending.
- Still open: funded Flutterwave probe (success path unconfirmed; keep REWARDS_VENDOR=vtpass), biller check command, F5, go-live; uncommitted F4, base URL fix, vendor tracking, tests, log.
### 2026-12-18 - Rewards: vendor routing tests - VERIFIED (test level)
- User-run: RewardVendorRoutingTest 5 passed / 15 assertions (no bound fake; Http::fake for both vendors). Verified: a new purchase records and uses the active vendor; a vtpass reward is requeried at VTpass while config=flutterwave and the reverse; a legacy reward (no vendor) goes to VTpass; an unconfigured recorded vendor stays unknown with no HTTP call.
- Not covered: RetryRewardDelivery and ResendRewardLink routing tests.
- Still unconfirmed: Flutterwave success path, status strings and lookup by our reference (F3 probe hit insufficient funds). Keep REWARDS_VENDOR=vtpass until the funded probe.
- Uncommitted: F4 vendor class, base URL fix, vendor tracking, three test files, this log. Stage by name; exclude .env, scripts/, .bak, a.out.
- Open: funded probe; biller check command; Retry/Resend routing tests; F5; go-live (static IP whitelisted, funded wallet, live key on server only); caps back to 1 and 5; Meta WhatsApp blocker 0.4; push (credential issue).
### 2026-12-18 - Rewards: Flutterwave vendor, vendor tracking, routing tests - COMMIT PREPARED
- Staged by name (12 files): FlutterwaveAirtimeVendor, AirtimeVendors, DeliverReward, RequeryRewards, RetryRewardDelivery, ResendRewardLink, config/rewards.php, .env.example, migration 2026_12_18_100000, FlutterwaveAirtimeVendorTest, RewardVendorTrackingTest, RewardVendorRoutingTest. Secret scan: only fake test strings (FLWSECK_TEST-abc, FLWSECK_TEST-x, FLWSECK-live); no real key.
- Left out: a.out, docs/PRODUCTION_LOG.md (own commit), StoreSalesController.php and SaleFormStockOrderTest.php (sale form stock order; test result never reported).
- Commit hash: record from git log.
- Open: sale form stock order test result and commit; funded Flutterwave probe (keep REWARDS_VENDOR=vtpass until then); biller check command; Retry/Resend routing tests; F5; go-live; caps back to 1 and 5; Meta WhatsApp blocker 0.4; push (credential issue).

### 2026-12-18 - Commits confirmed; push attempted
- Commits (user-run): 2da22ac Rewards Flutterwave vendor, vendor tracking, routing tests; ff1bae8 log; 595f9af sale form stock order (diff checked: only orderByDesc updated_at and id). RewardVendorRoutingTest 5 passed / 15 assertions; SaleFormStockOrderTest 3 passed / 6 assertions.
- Working tree check (user-run): clean except a stray empty a.out (0 bytes), removed and never committed.
- Not verified: browser check that restocking or selling moves an item to the top of the sale form.
- Open: funded Flutterwave probe (keep REWARDS_VENDOR=vtpass until then); biller check command; Retry/Resend routing tests; F5; go-live (static IP whitelisted, funded wallet, live key on server only); caps back to 1 and 5; Meta WhatsApp blocker 0.4.
