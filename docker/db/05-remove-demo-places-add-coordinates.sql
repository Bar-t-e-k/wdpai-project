BEGIN;

DELETE FROM places
WHERE (id = 1 AND name = 'Parkowa Altana Wyciszenia')
   OR (id = 2 AND name = 'Kawiarnia Czytelnia – Strefa Cicha')
   OR (id = 3 AND name = 'Mediateka – Czytelnia Sensoryczna');

ALTER TABLE places
    ADD COLUMN IF NOT EXISTS latitude DOUBLE PRECISION,
    ADD COLUMN IF NOT EXISTS longitude DOUBLE PRECISION;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conrelid = 'public.places'::regclass
          AND conname = 'places_coordinates_pair_check'
    ) THEN
        ALTER TABLE public.places
            ADD CONSTRAINT places_coordinates_pair_check
            CHECK ((latitude IS NULL) = (longitude IS NULL));
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conrelid = 'public.places'::regclass
          AND conname = 'places_latitude_range_check'
    ) THEN
        ALTER TABLE public.places
            ADD CONSTRAINT places_latitude_range_check
            CHECK (latitude IS NULL OR latitude BETWEEN -90 AND 90);
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conrelid = 'public.places'::regclass
          AND conname = 'places_longitude_range_check'
    ) THEN
        ALTER TABLE public.places
            ADD CONSTRAINT places_longitude_range_check
            CHECK (longitude IS NULL OR longitude BETWEEN -180 AND 180);
    END IF;
END;
$$;

CREATE INDEX IF NOT EXISTS places_coordinates_idx
    ON places (latitude, longitude)
    WHERE latitude IS NOT NULL AND longitude IS NOT NULL;

COMMIT;
