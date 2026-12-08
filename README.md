# Anyam Social

A simple community app built with Laravel. Members sign in with Anyam SSO,
update their profile and photo, publish text posts, follow other members, like
and comment on posts, and report posts or profiles for review.

## Local setup

From this directory, install dependencies and prepare the application:

```sh
composer install
test -f .env || cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
npm install
npm run build
php artisan serve
```

Open the local URL printed by `php artisan serve`. The application uses the
database configured in `.env`. Configure the SDK's `ANYAM_URL`,
`ANYAM_AUTH_URL`, `ANYAM_INTERNAL_URL`, `ANYAM_CLIENT_ID`,
`ANYAM_CLIENT_SECRET`, `ANYAM_REDIRECT_URI`, `ANYAM_ENV` and
`ANYAM_SIGNING_SECRET` as provided by the Anyam environment.

Social profiles are linked to stable Anyam user IDs, not email addresses.
Existing local accounts are not automatically linked. An administrator must
verify ownership and set the profile's `anyam_id` before that member can use
their existing posts. Account registration and password recovery are managed
by Anyam.

The Dockerfile builds the app for Anyam using the `anyam/laravel-base:8.5`
image. Configure persistent storage for profile photos when deploying, and
apply the database migrations to the target database. The application trusts
forwarded headers for URL generation, so expose it only through a trusted
proxy that replaces client-supplied forwarding headers.

## Tests

```sh
php artisan test
```
