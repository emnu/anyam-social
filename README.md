# Anyam Social

A simple community app built with Laravel. Members can create accounts, update
their profile and photo, publish text posts, follow other members, like and
comment on posts, and report posts or profiles for review.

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
database configured in `.env`. Configure a mail transport in `.env` to deliver
password reset links.

The Dockerfile builds the app for Anyam using the `anyam/laravel-base:8.5`
image. Configure persistent storage for profile photos when deploying, and
apply the database migrations to the target database.

## Tests

```sh
php artisan test
```
