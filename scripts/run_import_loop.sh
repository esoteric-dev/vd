#!/bin/bash

# Supervised importer loop: restarts on non-zero exit (retry after 30s)
API_URL='https://api.data.gov.in/resource/c967fe8f-69c4-42df-8afc-8a2c98057437?format=json&api-key=579b464db66ec23bdd000001e54acbb97fec4b314b9b372e8b4d148d'
BATCH=5000
RESUME_FLAG="--resume"
LOG=/tmp/import_full.log

mkdir -p "$(dirname "$LOG")"

while true; do
  php scripts/import_api.php --url="$API_URL" $RESUME_FLAG --batch-size=$BATCH >> "$LOG" 2>&1
  rc=$?
  echo "$(date -Iseconds) - importer exited with $rc" >> "$LOG"
  if [ $rc -eq 0 ]; then
    break
  fi
  sleep 30
done
