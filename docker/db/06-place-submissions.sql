BEGIN;

ALTER TABLE places
    ADD COLUMN IF NOT EXISTS description TEXT NOT NULL DEFAULT '',
    ADD COLUMN IF NOT EXISTS submission_status VARCHAR(20) NOT NULL DEFAULT 'approved',
    ADD COLUMN IF NOT EXISTS submitted_by BIGINT REFERENCES users (id) ON DELETE RESTRICT,
    ADD COLUMN IF NOT EXISTS reviewed_by BIGINT REFERENCES users (id) ON DELETE RESTRICT,
    ADD COLUMN IF NOT EXISTS reviewed_at TIMESTAMPTZ;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conrelid = 'public.places'::regclass
          AND conname = 'places_submission_status_check'
    ) THEN
        ALTER TABLE public.places
            ADD CONSTRAINT places_submission_status_check
            CHECK (submission_status IN ('pending', 'approved', 'rejected'));
    END IF;

    IF NOT EXISTS (
        SELECT 1
        FROM pg_constraint
        WHERE conrelid = 'public.places'::regclass
          AND conname = 'places_pending_submission_data_check'
    ) THEN
        ALTER TABLE public.places
            ADD CONSTRAINT places_pending_submission_data_check
            CHECK (
                submission_status <> 'pending'
                OR (
                    submitted_by IS NOT NULL
                    AND latitude IS NOT NULL
                    AND longitude IS NOT NULL
                )
            );
    END IF;
END;
$$;

CREATE INDEX IF NOT EXISTS places_pending_submissions_idx
    ON places (created_at, id)
    WHERE submission_status = 'pending';

COMMIT;
