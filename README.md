# wp-service-requests

**WordPress plugin** (PHP 8.3) for small IT / repair businesses: customers submit service requests on the website,
staff manage them in wp-admin.

- Custom post type `service_request` with registered post meta (email, status), exposed to the block editor / REST
- `[service_request_form]` **shortcode** with nonce check, sanitising, escaping and admin e-mail notification
- **REST API** route `POST /wp-json/wsr/v1/requests` returning `WP_Error` with field errors
- Admin list columns (status, email) via `manage_*_posts_columns` hooks
- Validation kept in a pure PHP function with tests; PHP lint + tests in GitHub Actions
- `docker compose up` starts WordPress + MariaDB with the plugin mounted (http://localhost:8080)
