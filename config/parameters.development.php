<?php

return [
    'base_url' => getenv('BASE_URL'),
    'db' => [
        'host' => getenv('DB_HOST'),
        'port' => getenv('DB_PORT'),
        'username' => getenv('DB_USERNAME'),
        'password' => getenv('DB_PASSWORD'),
        'name' => getenv('DB_NAME'),
        'options' => [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_OBJ,
        ],
    ],
    'mail' => [
        'from' => ['email' => getenv('MAIL_FROM'), 'name' => getenv('MAIL_FROM_NAME')],
        "smtp" => [
            'host' => getenv('MAIL_HOST'),
            'port' => getenv('MAIL_PORT'),
            'username' => getenv('MAIL_USERNAME'),
            'password' => getenv('MAIL_PASSWORD'),
            'encryption' => getenv('MAIL_ENCRYPTION') === 'false' ? false : getenv('MAIL_ENCRYPTION'),
        ],
    ],
    'media' => [
        'server' => getenv('MEDIA_SERVER'),
    ],
    'security' => [
        'firewall' => [
            'strategies' => [
                // Access tokens of the auth server. The JWKS URI defaults to
                // <issuer>/.well-known/jwks.json; set it when the issuer URL
                // is not reachable from the API (e.g. Docker).
                'jwt' => [
                    'issuer' => getenv('OIDC_ISSUER'),
                    'jwks_uri' => getenv('OIDC_JWKS_URI') ?: null,
                ],
            ],
        ],

    ],
    'file' => [
        // Files service (bucket of the API, private). Access key created on
        // the files service: bin/console key:create api --bucket=api
        'server' => getenv('FILES_SERVER'),
        'bucket' => getenv('FILES_BUCKET') ?: 'membership',
        'key_id' => getenv('FILES_KEY_ID'),
        'secret' => getenv('FILES_SECRET'),
        // Other buckets, by alias used in the code: $files->bucket('<alias>').
        // An alias missing here is taken as the bucket name.
        'buckets' => [],
    ],
    'notifications' => [
        // Notifications service (in-app notifications, queued emails). When
        // the server is empty, emails are sent directly over SMTP (mail.smtp).
        // Access key created on the service: bin/console key:create api
        'server' => getenv('NOTIFICATIONS_SERVER') ?: null,
        'key_id' => getenv('NOTIFICATIONS_KEY_ID') ?: null,
        'secret' => getenv('NOTIFICATIONS_SECRET') ?: null,
    ],
    'helloasso' => [
        'organization_slug' => getenv('HELLOASSO_ORGANIZATION_SLUG'),
        'credentials' => [
            'api_key' => getenv('HELLOASSO_API_KEY'),
            'api_secret' => getenv('HELLOASSO_API_SECRET'),
        ],
        'options' => [
            'sandbox' => true,
            'auth_storage' => ['type' => 'filesystem', 'options' => ['path' => APP_DIR . '/cache/auth.json']]
        ],
        'webhooks' => [
            'ips' => []
        ]
    ],
    'site_contact_url' => getenv('SITE_CONTACT_URL'),
    'site_billing_check_instructions_url' => getenv('SITE_BILLING_CHECK_INSTRUCTIONS_URL'),
    'site_billing_bank_transfer_instructions_url' => getenv('SITE_BILLING_BANK_TRANSFER_INSTRUCTIONS_URL'),
    // Club contact address: given in the membership confirmation email (also
    // as Reply-To) and recipient of the new request notice.
    'contact_email' => getenv('CONTACT_EMAIL') ?: '',
    // Club app (admin) URL, for the "see the request" link of the notice.
    'club_url' => getenv('CLUB_URL') ?: '',
    'site_event_return_url' => getenv('SITE_EVENT_RETURN_URL'),
    'site_membership_request_edit_url' => getenv('SITE_MEMBERSHIP_REQUEST_EDIT_URL'),
    'site_membership_request_payment_url' => getenv('SITE_MEMBERSHIP_REQUEST_PAYMENT_URL'),
];