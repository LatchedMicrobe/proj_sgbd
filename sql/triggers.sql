BEGIN;
SET LOCAL search_path TO public;

    CREATE OR REPLACE FUNCTION chk_velo_possible_emprunt_func()
    RETURNS TRIGGER
    LANGUAGE plpgsql
    AS $$
    DECLARE
        etat_velo VARCHAR(20);
        batterie_velo INTEGER;
    BEGIN
        SELECT etat, niveau_de_charge_baterie
        INTO etat_velo, batterie_velo
        FROM velos
        WHERE id_velo = NEW.id_velo
        FOR UPDATE;

        IF NOT FOUND THEN
            RAISE EXCEPTION 'Velo inexistant';
        END IF;

        IF etat_velo IS DISTINCT FROM 'disponible'
        OR batterie_velo IS NULL
        OR batterie_velo < 25
        THEN
            RAISE EXCEPTION 'Velo non disponible ou batterie insuffisante';
        END IF;

        RETURN NEW;
    END;
    $$;


    CREATE TRIGGER chk_velo_possible_emprunt
    BEFORE INSERT ON emprunts
    FOR EACH ROW
    EXECUTE FUNCTION chk_velo_possible_emprunt_func();

    --T2
    CREATE OR REPLACE FUNCTION change_etat_insert_emprunt_func()
    RETURNS TRIGGER
    LANGUAGE plpgsql
    AS $$

    BEGIN

        UPDATE velos
        SET etat = 'en emprunt'
        WHERE velos.id_velo = NEW.id_velo;

        RETURN NEW;
    END;
    $$
    ;

    CREATE TRIGGER change_etat_insert_emprunt
    AFTER INSERT ON emprunts
    FOR EACH ROW
    EXECUTE FUNCTION change_etat_insert_emprunt_func();
    --T3
    CREATE OR REPLACE FUNCTION update_etat_rmv_emprunt_before_func()
    RETURNS TRIGGER
    LANGUAGE plpgsql
    AS $$

    
    BEGIN
        
        PERFORM 1
        FROM velos
        WHERE velos.id_velo = NEW.id_velo
        FOR UPDATE;

        RETURN NEW;
    END;
    $$
    ;

    CREATE TRIGGER update_etat_rmv_emprunt_before
    BEFORE UPDATE OF dt_arrive ON emprunts
    FOR EACH ROW
    EXECUTE FUNCTION update_etat_rmv_emprunt_before_func();


    CREATE OR REPLACE FUNCTION update_etat_rmv_emprunt_after_func()
    RETURNS TRIGGER
    LANGUAGE plpgsql
    AS $$

    BEGIN
        IF (OLD.dt_arrive IS NULL AND NEW.dt_arrive IS NOT NULL)  
        THEN
            UPDATE velos
            SET etat = 'disponible'
            WHERE velos.id_velo = NEW.id_velo;
        END IF;

        RETURN NEW;
    END;
    $$
    ;

    CREATE TRIGGER update_etat_rmv_emprunt_after
    AFTER UPDATE ON emprunts
    FOR EACH ROW
    EXECUTE FUNCTION update_etat_rmv_emprunt_after_func();
    --T4
    CREATE OR REPLACE FUNCTION chk_velo_possible_maintenance_func()
    RETURNS TRIGGER
    LANGUAGE plpgsql
    AS $$
    DECLARE
    id_velo_maintenance INTEGER;
    etat_velo VARCHAR(20);
    BEGIN

        SELECT id_velo, etat INTO id_velo_maintenance, etat_velo
        FROM velos
        WHERE velos.id_velo = NEW.id_velo
        FOR UPDATE;

        IF (etat_velo  = 'en emprunt' OR etat_velo  = 'en maintenance' OR etat_velo is NULL)
        THEN
            RAISE EXCEPTION 'Current etat does not allow a maintenance';
        END IF;

        RETURN NEW;
    END;
    $$
    ;

    CREATE TRIGGER chk_velo_possible_maintenance
    BEFORE INSERT ON historique_maintenances
    FOR EACH ROW
    EXECUTE FUNCTION chk_velo_possible_maintenance_func();

    --T5
    CREATE OR REPLACE FUNCTION change_etat_insert_maintenance_func()
    RETURNS TRIGGER
    LANGUAGE plpgsql
    AS $$

    BEGIN

        UPDATE velos
        SET etat = 'en maintenance'
        WHERE velos.id_velo = NEW.id_velo;

        RETURN NEW;
    END;
    $$
    ;

    CREATE TRIGGER change_etat_insert_maintenance
    AFTER INSERT ON historique_maintenances
    FOR EACH ROW
    EXECUTE FUNCTION change_etat_insert_maintenance_func();
    --T6
    CREATE OR REPLACE FUNCTION update_etat_rmv_maintenance_before_func()
    RETURNS TRIGGER
    LANGUAGE plpgsql
    AS $$

    BEGIN
        
        PERFORM 1
        FROM velos
        WHERE velos.id_velo = NEW.id_velo
        FOR UPDATE;

        RETURN NEW;
    END;
    $$
    ;

    CREATE TRIGGER update_etat_rmv_maintenance_before
    BEFORE UPDATE ON historique_maintenances
    FOR EACH ROW
    EXECUTE FUNCTION update_etat_rmv_maintenance_before_func();


    CREATE OR REPLACE FUNCTION update_etat_rmv_maintenance_after_func()
    RETURNS TRIGGER
    LANGUAGE plpgsql
    AS $$
    BEGIN
        IF (OLD.dt_fin_intervention IS NULL AND NEW.dt_fin_intervention IS NOT NULL)    
        THEN
            UPDATE velos
            SET etat = 'disponible'
            WHERE velos.id_velo = NEW.id_velo;
        END IF;

        RETURN NEW;
    END;
    $$
    ;

    CREATE TRIGGER update_etat_rmv_maintenance_after
    AFTER UPDATE ON historique_maintenances
    FOR EACH ROW
    EXECUTE FUNCTION update_etat_rmv_maintenance_after_func();
    --T7
    CREATE OR REPLACE FUNCTION chk_transition_possible_func()
    RETURNS TRIGGER
    LANGUAGE plpgsql
    AS $$
    DECLARE
    
    BEGIN
        
        IF(
            (OLD.etat = 'en emprunt' AND NEW.etat = 'en maintenance') OR
            (OLD.etat = 'en maintenance' AND NEW.etat = 'en emprunt') OR
            (OLD.etat = 'en panne' AND NEW.etat = 'en emprunt')
        
        )
            THEN
            RAISE EXCEPTION 'Transition not allowed';
        END IF;

        
        
        -- Qualquer transição para en emprunt
        IF NEW.etat = 'en emprunt'
        THEN
            IF NOT EXISTS (
                SELECT 1
                FROM emprunts
                WHERE id_velo = OLD.id_velo
                AND dt_arrive IS NULL
            )
            OR EXISTS (
                SELECT 1
                FROM historique_maintenances
                WHERE id_velo = OLD.id_velo
                AND dt_fin_intervention IS NULL
            )
            THEN
                RAISE EXCEPTION 'Transition not allowed';
            END IF;
        END IF;


        -- Qualquer transição para en maintenance
        IF NEW.etat = 'en maintenance'
        THEN
            IF NOT EXISTS (
                SELECT 1
                FROM historique_maintenances
                WHERE id_velo = OLD.id_velo
                AND dt_fin_intervention IS NULL
            )
            OR EXISTS (
                SELECT 1
                FROM emprunts
                WHERE id_velo = OLD.id_velo
                AND dt_arrive IS NULL
            )
            THEN
                RAISE EXCEPTION 'Transition not allowed';
            END IF;
        END IF;


        -- Transição para disponible
        IF NEW.etat = 'disponible'
        THEN
            IF EXISTS (
                SELECT 1
                FROM emprunts
                WHERE id_velo = OLD.id_velo
                AND dt_arrive IS NULL
            )
            OR EXISTS (
                SELECT 1
                FROM historique_maintenances
                WHERE id_velo = OLD.id_velo
                AND dt_fin_intervention IS NULL
            )
            THEN
                RAISE EXCEPTION 'Transition not allowed';
            END IF;
        END IF;



        RETURN NEW;
    END;
    $$
    ;

    CREATE TRIGGER chk_transition_possible
    BEFORE UPDATE OF etat ON velos
    FOR EACH ROW
    EXECUTE FUNCTION chk_transition_possible_func();

COMMIT;
