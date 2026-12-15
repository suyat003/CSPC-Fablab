<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Purchase Request window
    |--------------------------------------------------------------------------
    |
    | How many days a customer gets to file their Purchase Request with CSPC
    | procurement and bring back a PR number. The order waits, holding its
    | stock, until then; past it the order is closed and the stock released.
    |
    | The deadline is stamped onto each order at checkout, so changing this
    | only affects orders placed afterwards — it never moves the goalposts on
    | a customer who has already started.
    |
    */

    'pr_deadline_days' => (int) env('FABLAB_PR_DEADLINE_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Checkout window
    |--------------------------------------------------------------------------
    |
    | How many days a customer gets to check out (or decline) once FabLab has
    | set the final price of an order they submitted. The order holds its
    | stock and materials meanwhile; past the deadline it is cancelled and
    | they are released. Stamped on the order when the price is set, like the
    | PR deadline, so a change only affects prices set afterwards.
    |
    */

    'checkout_days' => (int) env('FABLAB_CHECKOUT_DAYS', 7),

    /*
    |--------------------------------------------------------------------------
    | Procurement contact
    |--------------------------------------------------------------------------
    |
    | Where customers are sent to file the Purchase Request. Shown at checkout
    | and on the order once it is waiting.
    |
    */

    'procurement_email' => env('FABLAB_PROCUREMENT_EMAIL', 'procurement@cspc.edu.ph'),

    /*
    |--------------------------------------------------------------------------
    | Contact details
    |--------------------------------------------------------------------------
    |
    | Shown in the landing page's Contact section and footer, next to the
    | FabLab's location at CSPC. Each one is left out while it is blank, so
    | the page never shows a made-up detail. The Facebook page must be an
    | https:// address.
    |
    */
    'contact_email' => env('FABLAB_CONTACT_EMAIL'),
    'contact_phone' => env('FABLAB_CONTACT_PHONE'),
    'office_hours' => env('FABLAB_OFFICE_HOURS'),
    'facebook_url' => env('FABLAB_FACEBOOK_URL'),

    /*
    |--------------------------------------------------------------------------
    | Privacy contact
    |--------------------------------------------------------------------------
    |
    | Where the Privacy Policy (/privacy-policy) tells people to write about
    | their personal data: to see it, correct it, or have it removed. Left
    | blank, the page uses FABLAB_CONTACT_EMAIL, then MAIL_FROM_ADDRESS (the
    | address the site's e-mails come from), so set this when neither of
    | those mailboxes is the right one.
    |
    */
    'privacy_email' => env('FABLAB_PRIVACY_EMAIL'),

    /*
    |--------------------------------------------------------------------------
    | Who can sign in as a customer
    |--------------------------------------------------------------------------
    |
    | The email domains a customer's Google account must be on, comma-
    | separated: CSPC school accounts and Gmail by default. Set it blank to
    | let any Google account in. Staff and admins can use any address.
    | App\Support\AllowedEmailDomains reads it.
    |
    */
    'allowed_email_domains' => env('GOOGLE_ALLOWED_DOMAINS', 'my.cspc.edu.ph,gmail.com'),

    /*
    |--------------------------------------------------------------------------
    | Starting data
    |--------------------------------------------------------------------------
    |
    | Applied each time fablab-app starts (docker/entrypoint.sh runs
    | `php artisan setup:starting-data` after the migrations), so a server
    | can be set up from docker/.env alone, with no command typed. Neither
    | setting ever deletes anything.
    |
    | admin_email: this Google account is the admin. It is created if it
    | isn't there yet, named admin_name ("Admin" when blank), or given the
    | admin role if it is, say from signing in once as a customer.
    |
    | demo_data: true loads the sample products, orders and accounts, the
    | same as `./fablab.sh install --demo`, into a database with no products
    | yet. So a restart never loads them twice, and they never mix into a
    | real catalogue.
    |
    */
    'admin_email' => env('FABLAB_ADMIN_EMAIL'),
    'admin_name' => env('FABLAB_ADMIN_NAME'),
    'demo_data' => env('FABLAB_DEMO_DATA', false),

];
