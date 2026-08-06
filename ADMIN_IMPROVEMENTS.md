# MelakaTour Admin — Improved Version

This version is aligned with the Firebase Realtime Database structure used by the Flutter app.

## New improvements

- Added **Manage Users** with search, role filtering and controlled role updates.
- Added **Trip Planner Overview** for records stored under `/planners/{userKey}`.
- Improved dashboard with total planned visits and latest pending driver applications.
- Refreshed responsive admin styling and added clearer badges, empty states and navigation.
- Prevented an administrator from accidentally removing their own admin role.
- Removed `.env`, `vendor`, `node_modules`, build cache and Git history from the delivery ZIP.

## Setup

1. Copy `.env.example` to `.env`.
2. Fill in `FIREBASE_API_KEY` and `FIREBASE_DATABASE_URL`.
3. Run `composer install` and `npm install`.
4. Run `php artisan key:generate`.
5. Start with `php artisan serve` (and `npm run dev` if frontend assets are rebuilt).

Admin login requires a Firebase Authentication account whose matching `/users/{uid}/role` is `admin`.
