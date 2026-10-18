USE advokatu_tinklas;

-- Admin (password: admin123)
UPDATE vartotojas SET slaptazodis = '$2y$10$SxGnJTOwllHD.ClA4yt.V.V5OGK/taq3rWlLnHTq.R1lDT2OrLH8W' WHERE el_pastas = 'admin@advokatu.lt';

-- All demo accounts (password: demo123)
UPDATE vartotojas SET slaptazodis = '$2y$10$SHggXPVR40BhIUVZVlo6MOqMan9RTI0QHiU72OdSx27A3sYL4J1ae' WHERE el_pastas = 'jonas.p@advokatu.lt';
UPDATE vartotojas SET slaptazodis = '$2y$10$SHggXPVR40BhIUVZVlo6MOqMan9RTI0QHiU72OdSx27A3sYL4J1ae' WHERE el_pastas = 'ona.k@advokatu.lt';
UPDATE vartotojas SET slaptazodis = '$2y$10$SHggXPVR40BhIUVZVlo6MOqMan9RTI0QHiU72OdSx27A3sYL4J1ae' WHERE el_pastas = 'petras.j@advokatu.lt';
UPDATE vartotojas SET slaptazodis = '$2y$10$SHggXPVR40BhIUVZVlo6MOqMan9RTI0QHiU72OdSx27A3sYL4J1ae' WHERE el_pastas = 'tomas@gmail.com';