# Tomas Oppus (San Isidro), Southern Leyte MDRRMO API & GIS Assets.

PHP 8.3 + PostgreSQL API and 9 QGIS-exported GeoJSON layers for Tomas Oppus (Brgy. San Isidro hub), Southern Leyte.

## Render Deployment
1. Create a **PostgreSQL** database on Render and copy its Internal Connection String.
2. Create a **Web Service** from `itsrullyofficial-prog/mdrrmo-api.` using `Dockerfile`.
3. Add environment variable `DATABASE_URL` with your PostgreSQL connection string.
4. Tables (`public.emergency_incidents` and `public.incident_photos`) are created automatically on first request.

## Endpoints
- `GET /` — Health check (`?db=check` for safe database diagnostics)
- `POST /api/incidents/create.php` — Submit incident (`emergency_type`, `description`, `persons_affected`, `latitude`, `longitude`, optional `gps_accuracy`, optional `photo`)
- `GET /api/incidents/list.php` — List recent incidents with photo metadata
- `GET /api/incidents/view.php?id=<id>` — Single incident details with photo metadata
- `GET /api/incidents/photo.php?id=<id>` — Stream stored incident photo (`BYTEA`)
- `GET /gis/tomas_oppus_*.geojson` — 9 Tomas Oppus QGIS GeoJSON layers
