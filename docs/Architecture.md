# Architecture Overview

## Design Principles
The Courier Management Software follows an Enterprise API-first architecture designed to support an Admin Portal, Mobile Apps, Driver Portal, and Customer Portal from a single backend.

## Core Layers
1. **Controllers (Routing Layer)**: Thin layer responsible only for HTTP request handling and validation. Delegates completely to Services.
2. **Services (Business Logic Layer)**: The heart of the application. Contains all workflow, transaction management, and domain logic. Ensures zero business logic leaks.
3. **Repositories (Data Access Layer)**: Abstracts the Eloquent models. Handles complex queries and caching.
4. **Filament (Admin UI Layer)**: Auto-generated CRUD resources utilizing the same Service layer as the APIs to ensure consistency.

## Strict Rules
- **No Duplicate Logic**: If a web portal and mobile app do the same thing, they must call the same Service method.
- **No Business Logic in Views/Controllers**: Validation only.
