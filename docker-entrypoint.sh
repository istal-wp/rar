echo '#!/bin/bash
set -e

echo "======================================"
echo "  BRIGHTPATH Loogistics — Boot"
echo "======================================"

<<<<<<< HEAD
=======
# ── Ensure uploads directory exists ─────────────────────────
>>>>>>> dfeb75a1f8c9ca45404058871d21fb4f6b5b5ecc
mkdir -p /var/www/html/uploads/resumes
chown -R www-data:www-data /var/www/html/uploads
chmod -R 775 /var/www/html/uploads
echo "Upload directories ready."

<<<<<<< HEAD
echo "Starting Apache..."
exec "$@"' > docker-entrypoint.sh
=======
echo "🚀 Starting Apache..."
exec "$@"
>>>>>>> dfeb75a1f8c9ca45404058871d21fb4f6b5b5ecc
