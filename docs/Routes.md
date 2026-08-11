# Routing Overview

## Web Routes (`routes/web.php`)
The monolithic web views have been deprecated to support the Website Separation initiative. 
- `/` -> Restricted Operations Portal
- `/tracking` -> Public Tracking search engine

## Filament Admin Routes
Managed internally by Filament PHP. Registered dynamically based on `app/Filament/Resources`.
- Prefix: `/admin`

## API Routes (`routes/api.php`)
Used by external portals, driver apps, and the public website frontend. See `APIs.md` for details.
