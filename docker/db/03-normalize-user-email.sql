BEGIN;

DO $$
DECLARE
    email_constraint RECORD;
BEGIN
    IF EXISTS (
        SELECT LOWER(email)
        FROM public.users
        GROUP BY LOWER(email)
        HAVING COUNT(*) > 1
    ) THEN
        RAISE EXCEPTION
            'Cannot enforce case-insensitive email uniqueness: duplicate addresses exist.';
    END IF;

    FOR email_constraint IN
        SELECT con.conname
        FROM pg_constraint AS con
        WHERE con.conrelid = 'public.users'::regclass
          AND con.contype = 'u'
          AND con.conkey = ARRAY[
              (
                  SELECT att.attnum
                  FROM pg_attribute AS att
                  WHERE att.attrelid = 'public.users'::regclass
                    AND att.attname = 'email'
                    AND NOT att.attisdropped
              )
          ]::smallint[]
    LOOP
        EXECUTE format(
            'ALTER TABLE public.users DROP CONSTRAINT %I',
            email_constraint.conname
        );
    END LOOP;
END;
$$;

CREATE UNIQUE INDEX IF NOT EXISTS users_email_unique ON public.users (LOWER(email));

COMMIT;
