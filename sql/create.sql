-- ============================================================
--   Nom de la base   :  Flotte de Vélos                                
--   Nom de SGBD      :  PostgreSQL                  
--   Date de creation :  05/11/2026                      
-- ============================================================

-- ============================================================
--   Table : Vélos                                            
-- ============================================================

CREATE TABLE velos
(
    id_velo                         SERIAL                  NOT NULL,
    marque                          VARCHAR(20)                     ,
    modele                          VARCHAR(20)                     ,
    dt_mise_en_service              DATE                            ,
    etat                            VARCHAR(20)                     ,
    niveau_de_charge_baterie        INTEGER                         ,
    id_station                      INTEGER                         ,
    CONSTRAINT pk_velo PRIMARY KEY (id_velo)                      
);

-- ============================================================
--   Table : Historique Maintenance                                            
-- ============================================================
CREATE TABLE historique_maintenances
(
    id_maintenance                  SERIAL                  NOT NULL,
    dt_intervention                 DATE                            ,
    dt_fin_intervention              DATE                            ,
    nature_intervention             VARCHAR(20)                     ,
    duree_intervention              INTEGER                         ,
    id_velo                         INTEGER                 NOT NULL,
    CONSTRAINT pk_maintenance PRIMARY KEY (id_maintenance)        
);

-- ============================================================
--   Table : Stations                                            
-- ============================================================
CREATE TABLE stations
(
    id_station                      SERIAL                 NOT NULL,
    nom_station                     VARCHAR(20)                    ,
    coordones_gps                   GEOGRAPHY(POINT, 4326)         ,
    capacite                        INTEGER                        ,
    id_adresse                      INTEGER    UNIQUE      NOT NULL,
    CONSTRAINT pk_station PRIMARY KEY (id_station)                
);

-- ============================================================
--   Table : Adhérents                                            
-- ============================================================
CREATE TABLE adherents
(
    id_adherent                     SERIAL                 NOT NULL,
    nom_adherent                    VARCHAR(20)                    ,
    prenom                          VARCHAR(20)                    ,
    email                           VARCHAR(20)                    ,
    numero_tel                      VARCHAR(20)                    ,
    dt_adhesion                     DATE                           ,
    id_adresse                      INTEGER                NOT NULL,    
    CONSTRAINT pk_adherent PRIMARY KEY (id_adherent)              
);

-- ============================================================
--   Table : Emprunts                                            
-- ============================================================
CREATE TABLE emprunts
(
    id_emprunt                      SERIAL                  NOT NULL,
    dt_depart                       DATE                    NOT NULL,
    dt_arrive                       DATE                            ,
    temps_depart                    TIME                            ,
    temps_arrive                    TIME                            ,
    distance_parcourue              NUMERIC(3,2)                    ,
    id_velo                         INTEGER                 NOT NULL,
    id_station_depart               INTEGER                 NOT NULL,
    id_station_arrive               INTEGER                         ,
    id_adherent                     INTEGER                 NOT NULL,
    CONSTRAINT pk_emprunt PRIMARY KEY (id_emprunt)                
);

-- ============================================================
--   Table : Adresses                                            
-- ============================================================
CREATE TABLE adresses
(
    id_adresse                      SERIAL                  NOT NULL,
    adresse                         VARCHAR(20)                     ,
    commune                         VARCHAR(20)                     ,
    CONSTRAINT pk_adresse PRIMARY KEY (id_adresse)                
);

-- ============================================================
--   Constraints FK tables                                          
-- ============================================================

ALTER TABLE velos
    ADD CONSTRAINT fk_velo FOREIGN KEY (id_station)
       REFERENCES stations (id_station);

ALTER TABLE historique_maintenances
    ADD CONSTRAINT fk_maintenance FOREIGN KEY (id_velo)
       REFERENCES velos (id_velo);

ALTER TABLE stations
    ADD CONSTRAINT fk_station FOREIGN KEY (id_adresse)
       REFERENCES adresses (id_adresse);

ALTER TABLE adherents
    ADD CONSTRAINT fk_adherent FOREIGN KEY (id_adresse)
       REFERENCES adresses (id_adresse);

ALTER TABLE emprunts
    ADD CONSTRAINT fk1_emprunt FOREIGN KEY (id_velo)
       REFERENCES velos (id_velo),
    ADD CONSTRAINT fk2_emprunt FOREIGN KEY (id_station_depart)
       REFERENCES stations (id_station),
    ADD CONSTRAINT fk3_emprunt FOREIGN KEY (id_station_arrive)
       REFERENCES stations (id_station),
    ADD CONSTRAINT fk4_emprunt FOREIGN KEY (id_adherent)
       REFERENCES adherents (id_adherent);

-- ============================================================
--   Constraints check tables                                          
-- ============================================================
ALTER TABLE velos
    ADD CONSTRAINT chk_etat_velo CHECK (velos.etat IN ('disponible','en emprunt','en maintenance','en panne'));

ALTER TABLE velos
    ADD CONSTRAINT chk_niveau_de_charge_baterie_velo CHECK (niveau_de_charge_baterie BETWEEN 0 AND  100 OR niveau_de_charge_baterie IS NULL);

ALTER TABLE emprunts
    ADD CONSTRAINT chk_dt_emprunt_emprunt CHECK (emprunts.dt_depart <= emprunts.dt_arrive OR emprunts.dt_arrive IS NULL);

CREATE UNIQUE INDEX uq_adherent_emprunt_cours
ON emprunts (id_adherent)
WHERE dt_arrive IS NULL;

CREATE UNIQUE INDEX uq_velo_emprunt_cours
ON emprunts (id_velo)
WHERE dt_arrive IS NULL;

CREATE UNIQUE INDEX uq_velo_maintenance_cours
ON historique_maintenances (id_velo)
WHERE dt_fin_intervention IS NULL;

    --TODO: A station can only have a number of relationships with velos at most equal to its max capacity (use functions)

-- ============================================================
--   Triggers tables                                          
-- ============================================================
    --A adhrent can only have a single emprunt "en cours" (discuss if emprunt should have attribut etat), for now implement using dt arrive IS NULL
    --TODO (probably with multiple triggers): Update etat of velo according to the relationship it gets (if it has a relationship stocke, is disponible, if we insert the velo in a relationship with emprunt, it should change to en emprunt, the same with maintenance)
    
    --A velo can only be in emprunt if its state is disponible and if its battery is suficient
    
    --T1
    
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