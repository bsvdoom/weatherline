#!/bin/sh

echo 'Running npm ci'
npm ci
npm run dev -- --host
