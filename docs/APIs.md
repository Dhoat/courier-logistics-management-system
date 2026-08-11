# API Documentation

## V1 API Endpoints

### Public Endpoints (Throttled)
- `GET /api/v1/tracking/{awb}`: Fetch real-time shipment status and timeline.
- `POST /api/v1/contact`: Submit contact form.
- `POST /api/v1/franchise`: Submit franchise application.
- `POST /api/v1/careers`: Submit job application with resume.

### Internal Auth API
- `POST /api/v1/login`: Authenticate and issue Sanctum token.

### Protected API (Requires Bearer Token)
- `POST /api/v1/logout`: Revoke token.
- `GET /api/v1/profile`: Retrieve user profile data.

## Future API Roadmap
- `DriverApiController`: Runsheet generation, POD upload, Status updates.
- `MerchantApiController`: Bulk AWB creation, Invoice retrieval.
