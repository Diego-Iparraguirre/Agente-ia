#!/bin/sh
set -e

archivo=$(mktemp)
node /demo/credenciales.js "$archivo"
n8n import:credentials --input="$archivo"
rm -f "$archivo"

# The keys stay encrypted inside n8n; the process does not need them.
unset COHERE_API_KEY TAVILY_API_KEY

exec n8n start
