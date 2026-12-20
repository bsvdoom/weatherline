# Database Structure Improvement Suggestions

This document summarizes the gaps, risks, and recommended optimizations identified while reviewing the Weatherline project's database architecture and migration data.

---

## 1. Missing primary keys and uniqueness constraints (PRIMARY KEY / UNIQUE)
* **Problem:**
  The measurement tables (`minimum_temperatures`, `maximum_temperatures`, `precipitation`) currently have neither a `PRIMARY KEY` nor a `UNIQUE` index on the `(city_id, date)` column pair.
* **Risks:**
  - **Data integrity:** The business model allows at most one measurement per city per day. Without a constraint, duplicate records can result from faulty data sources, repeated imports, or concurrent writes.
  - **Distorted aggregates:** Duplicate records distort aggregates such as `AVG()` and `COUNT()`.
  - **Performance:** Without indexes, MySQL's query optimizer must perform a full table scan (`type: ALL`). Even the current ~450,000 records cause unnecessary I/O and CPU load.
* **Recommendation:**
  ```sql
  ALTER TABLE minimum_temperatures ADD PRIMARY KEY (city_id, date);
  ALTER TABLE maximum_temperatures ADD PRIMARY KEY (city_id, date);
  ALTER TABLE precipitation ADD PRIMARY KEY (city_id, date);
  ```
  The composite key order (`city_id`, then `date`) fits the queries: both city queries (`city_id = ? AND date BETWEEN ? AND ?`) and regional queries (`city_id IN (...) AND date BETWEEN ? AND ?`) read an index range for each city. A separate `date` index is therefore unnecessary for now; it would only be justified if date-only queries without a city filter are added later.

---

## 2. Date data type: native `DATE` instead of `BIGINT`
* **Problem:**
  Dates in the measurement tables are defined as `BIGINT` (for example, `19010101`).
* **Risks:**
  - **Wasted storage:** A `BIGINT` column uses 8 bytes, while MySQL's native `DATE` type uses only 3. Across millions of rows and composite indexes, this unnecessarily consumes memory (InnoDB buffer pool) and disk I/O bandwidth.
  - **No type validation:** `BIGINT` accepts invalid dates (for example, `20240231` or negative numbers), so the database cannot enforce date integrity.
  - **Awkward queries:** Native date functions (`DATE_ADD`, `BETWEEN`, formatting, intervals) would require repeated type conversion (`STR_TO_DATE`), which can prevent efficient index use (SARGable queries).
* **Recommendation:**
  Convert the column to `DATE NOT NULL`:
  ```sql
  ALTER TABLE minimum_temperatures MODIFY COLUMN date DATE NOT NULL;
  ```

---

## 3. Table structure: consolidate measurements into a single table
* **Problem:**
  Minimum temperature, maximum temperature, and precipitation are stored in three separate tables.
* **Risk:**
  To retrieve a city's complete daily weather report, the system must combine all three tables (using either an expensive `UNION ALL` + `GROUP BY` or multiple `JOIN` operations). This multiplies I/O operations and cache usage.
* **Recommendation:**
  Create a unified `weather_measurements` (or `daily_weather`) table. This greatly simplifies queries (no `UNION` required), serves a daily record with a single I/O operation, and allows all measurement values to be updated in an atomic transaction.

---

## 4. Referential integrity: missing foreign keys
* **Problem:**
  The `city_id` columns in the measurement tables are not linked to `cities(id)` by foreign keys.
* **Risk:**
  Measurements can be inserted for nonexistent cities, and deleting a city can leave orphaned measurement records in the tables.
* **Recommendation:**
  Add a foreign key constraint (`FOREIGN KEY ... REFERENCES cities(id)`) with an appropriate cascading delete or restriction rule (`ON DELETE RESTRICT` or `CASCADE`).

---

## 5. Handling missing data: use `NULL` instead of sentinel values (`-999`)
* **Problem:**
  Missing or invalid measurements in the source data are represented by `-999`.
* **Risk:**
  If a SQL query or application code forgets to filter these manually (`NULLIF(val, -999)` or `WHERE val != -999`), built-in aggregate functions (`AVG()`, `MIN()`) return incorrect results. For example, `-999` drastically lowers the average temperature.
* **Recommendation:**
  Convert `-999` values to database `NULL` during import. Standard SQL aggregate functions (`AVG`, `MIN`, `MAX`) automatically and correctly ignore `NULL` values.

---

## 6. Numeric precision: use `DECIMAL` instead of floating-point (`FLOAT`)
* **Problem:**
  Storing temperature and precipitation as floating-point values can cause rounding errors (for example, `1.1` may be stored as `1.1000000238418579`).
* **Recommendation:**
  Given the meteorological precision of one decimal place (0.1 °C, 0.1 mm), use fixed-precision `DECIMAL(3,1)` for temperature (range: -99.9 to 99.9) and `DECIMAL(4,1)` for precipitation (range: 0.0 to 999.9, with a `CHECK (precipitation >= 0)` constraint).
  This can be combined with item 5: `-999` does not fit in the narrower range (and the `CHECK` constraint excludes it for precipitation), so convert `-999` values to `NULL` and allow `NULL` in the columns before changing their types.

---

## 7. Data source and migration anomaly (city ID mismatch)
* **Identified bug:**
  In `migrations/002_import_city_data.sql`, ID 10 is assigned as follows:
  ```sql
  INSERT INTO cities (id, name, region) VALUES (10, 'Túrkeve', 'Northern Hungary and the Great Plain');
  ```
  However, in the measurement import script (`migrations/003_import_weather_data.py`) and its CSV files, ID 10 actually belongs to **Túrkeve** (`tx_o_Turkeve_19012023.csv`), while Szombathely's correct ID is 9.
* **Recommendation:**
  The migration SQL should assign `Túrkeve` to ID 10 to ensure consistency.

---

## 8. Naming conventions
* **Observation:**
  At the database level, consistently use the industry-standard relational database convention `snake_case` for table and column names (for example, `temp_min`, `temp_max`, `weather_measurements`).
* **Recommendation:**
  The application layer (API / ORM / Data Mapper) should map fields to the `camelCase` format expected by TypeScript and modern frameworks, keeping database and frontend/backend naming conventions clear.
