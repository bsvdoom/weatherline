#!/bin/bash

# This will only work inside the container, which is what matters here.
python3 "/docker-entrypoint-initdb.d/003_import_weather_data.py"
