# Weatherline — Meteorological Reports (PHP / React Full-Stack Demo)

## About this project

A full-stack application that turns Hungarian meteorological data (daily
temperature and precipitation for seven cities, 2023) into interactive
reports: per-city queries and region-wide averaged views over an arbitrary
date range.

I built this as the solution to a take-home assignment I completed for a
software company hiring evaluation; the assignment brief and scaffolding are
theirs, the application code is mine. I publish it as a portfolio demo with
the company's identity anonymized.

**Stack:** PHP 8 backend with a small custom router/framework layer, React 19 +
TypeScript + Vite + Tailwind CSS frontend, MySQL, Docker Compose for the full
stack, PHPUnit tests, PHPStan static analysis, php-cs-fixer formatting.

**What it demonstrates:**

- A hand-written PHP request/router/response layer without a framework — see
  [api/src/Framework](api/src/Framework) — extended to add typed JSON API endpoints
- End-to-end type safety: shared TS types on the client, PHPStan-clean PHP on the server
- SQL schema review with concrete remediation recommendations, written up in
  [db-suggestions.md](db-suggestions.md) (missing keys/uniqueness constraints, index
  design, and the resulting query plans)
- Backend tests with PHPUnit; data import via a Python/SQL migration pipeline
- Multi-container Docker Compose setup with separate dev and production images

**Quick start:** extract `migrations/data.zip` in place (see below), then
`docker compose up prod db` and open http://localhost:8300.

## Prerequisites

Install the following tools:

- [Docker](https://docs.docker.com/get-started/get-docker/) and [Docker Compose](https://docs.docker.com/compose/install/)
- `git` (for example, [Git Bash](https://git-scm.com/downloads/win))

The commands below are written for `bash`. You can use `cmd`, PowerShell, or another shell, but you may need to adapt the commands.

Clone this repository, or download and extract its source archive.

Create the `.env` file containing the Docker container settings:

```sh
cd weatherline
cp .env.example .env
```

## Assignment

Build a full-stack application that creates reports from meteorological data. You may complete the tasks in any order. We will evaluate the result by building, starting, and using the `prod` and `db` Docker containers and by reviewing the source code. Before handing in the assignment, make sure this command completes successfully:

```sh
docker compose up prod db
```

The finished application should be available at `http://localhost:8300` and work correctly. Modify only the contents of `api/` and `client/`, the `db-suggestions.md` file, and, if necessary, `docker-compose.yaml`.

### Development environment and Docker

Prepare the data required for the assignment. It is in `migrations/data.zip`. Extract its contents into the same directory. The files will be loaded automatically when the `db` container starts.

```sh
cd migrations
unzip data.zip
```

Start the Docker containers needed for development:

```sh
docker compose up api-dev client-dev db
```

After startup, check that the dependency installation scripts (`composer install` and `npm ci`) have completed. Docker needs write access to the `api/` and `client/` directories because the installers write files there. They will fail if the directories are not writable. Look for messages like these in the console (they may not appear consecutively):

```
weatherline-db          | [INFO] /docker-entrypoint-initdb.d/tx_o_Budapest_19012023.csv data import succeeded
weatherline-db          | 2026-03-06T13:31:41.803028Z 0 [System] [MY-010931] [Server] /usr/sbin/mysqld: ready for connections.
weatherline-client-dev  |   VITE v7.3.1  ready in 149 ms
weatherline-client-dev  |
weatherline-client-dev  |   ➜  Local:   http://localhost:5173/
weatherline-api-dev     | 2026-03-06 13:31:45,850 INFO exited: composer-install (exit status 0; expected)
```

Check the `api-dev` container with:

```sh
$ curl localhost:8080/hello?name=guest

{"message":"Hello, guest!"}
```

Check `client-dev` with:

```sh
$ curl localhost:5173

<!doctype html>
<html lang="hu">

<head>
# etc.
```

If the messages above are missing, the check commands return different responses, or you encounter another issue, open an issue on the repository.

The sample data is stored in a MySQL database available from the host on port `8081`. The username and password are both `root`. You can also access it from inside the container:

```sh
docker compose exec db sh -c 'mysql --user=root --password=root'
```

Use `camelCase` for variable, function, function parameter, and field names in the source code. Format class, type, and React component names in `PascalCase`.

### Backend

Use PHP on the server side and the provided [framework components](./api/src/Framework) to handle HTTP requests and database queries. Implement these two endpoints:

1. Accept a city ID, start date, and end date as query parameters, and return the city's weather data.
2. Accept a _region name_ (for example, Transdanubia), start date, and end date as query parameters, and return the _averaged_ weather data for the cities in that region.

On the client side, display the data in a table with minimum, maximum, and average temperature and precipitation, including units. Show the median and mode of each column in the table footer.

You may choose the endpoint paths, query parameter names, and response structure. The goal is to display the data. Endpoints must return JSON. You may add more endpoints if needed.

### Frontend

Use React, TypeScript, and Vite to create two views:

1. Let the user select a city, start date, and end date. A button should fetch the city's weather data for the selected period and display it in a table with minimum, maximum, and average temperature and precipitation, including units.
2. Let the user select a _region_, start date, and end date. A button should fetch the _averaged_ weather data for the region and selected period and display it in a table with minimum, maximum, and average temperature and precipitation, including units.

Calculate average temperature from the minimum and maximum temperature values. You may choose how users navigate between the views; a routing library such as [TanStack Router](https://tanstack.com/router/latest) is optional. You may style the views as you like, but do not leave the browser's default appearance. Use Tailwind CSS if possible; plain CSS is also fine.

### Optional tasks

These tasks are optional and provide an opportunity to demonstrate deeper knowledge of the technologies:

1. Allow switching between SI and imperial units in the UI (Celsius/Fahrenheit and millimeters/inches).
2. Write automated tests for the backend using PHPUnit.
3. Review the database structure and contents. Document suggested fixes and improvements in `db-suggestions.md`.
4. Run the PHP formatter and static analysis commands (`composer format`, `composer analyse`) and fix any reported issues.
