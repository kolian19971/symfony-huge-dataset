Huge Dataset Processor (Symfony + Redis)

Description
- One endpoint: GET /process-huge-dataset
- Simulates heavy work with sleep(10)
- Response cached in Redis for 60s (no filesystem cache)
- Concurrency: only one refresher at a time (distributed lock)
- If cache is empty AND another request is refreshing → 202 Accepted
- If stale cache exists AND another request is refreshing → return stale + header: X-Cache-Status: STALE
- Fresh hit → 200 OK + X-Cache-Status: HIT
- Refreshed by this call → 200 OK + X-Cache-Status: REFRESHED

Data structure
- Returns a JSON array with ≥5 objects, each with ≥2 fields.
  Example:
  [{"id":1,"name":"Facebook Ads - Tier1","clicks":1200,"conversions":45,"roi":120},
  {"id":2,"name":"Google UAC - Mobile","clicks":980,"conversions":32,"roi":95},
  {"id":3,"name":"Native Ads - Taboola","clicks":1450,"conversions":50,"roi":140},
  {"id":4,"name":"TikTok Viral Campaign","clicks":2100,"conversions":70,"roi":180},
  {"id":5,"name":"Push Traffic - PopAds","clicks":750,"conversions":18,"roi":65}]

Docs
- OpenAPI annotations present.
- Swagger UI: http://localhost:8080/api/doc
- Quick check: curl -i http://localhost:8080/process-huge-dataset

Run (Docker)
1) docker compose build --no-cache
2) docker compose up -d
   API:     http://localhost:8080/process-huge-dataset
   Swagger: http://localhost:8080/api/doc

Notes
- Requires PHP 8.0+ / Symfony 6.0+ (for non‑Docker runs) and Redis for cache+lock.
- Env: REDIS_URL=redis://redis:6379, DATASET_FRESH_TTL=60, DATASET_STALE_TTL=60
