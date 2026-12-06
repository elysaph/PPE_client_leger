<?php

declare(strict_types=1);

class GeocodageException extends RuntimeException
{
}

class GeocodagePostal
{
    private const SERVICE_PAR_DEFAUT = 'https://nominatim.openstreetmap.org/search';

    public function __construct(private PDO $bdd)
    {
    }

    /**
     * @return array{latitude: float, longitude: float}
     */
    public function obtenirCoordonnees(string $codePostal): array
    {
        $codePostal = preg_replace('/\s+/', '', trim($codePostal));
        if (!is_string($codePostal) || preg_match('/\A\d{5}\z/', $codePostal) !== 1) {
            throw new InvalidArgumentException('Le code postal doit contenir 5 chiffres.');
        }

        $coordonnees = $this->chercherEnCache($codePostal);
        if ($coordonnees !== null) {
            return $coordonnees;
        }

        $cheminVerrou = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'proxiprof-geocodage.lock';
        $verrou = fopen($cheminVerrou, 'c+');
        if ($verrou === false || !flock($verrou, LOCK_EX)) {
            if (is_resource($verrou)) {
                fclose($verrou);
            }
            throw new GeocodageException('Le service de localisation est temporairement indisponible.');
        }

        try {
            $coordonnees = $this->chercherEnCache($codePostal);
            if ($coordonnees !== null) {
                return $coordonnees;
            }

            $this->attendreLimiteDeRequetes($verrou);
            try {
                $coordonnees = $this->interrogerService($codePostal);
            } finally {
                $this->enregistrerHeureRequete($verrou);
            }

            $requete = $this->bdd->prepare(
                'INSERT INTO geolocalisation_code_postal (code_postal, latitude, longitude)
                 VALUES (:code_postal, :latitude, :longitude)
                 ON DUPLICATE KEY UPDATE
                    latitude = VALUES(latitude),
                    longitude = VALUES(longitude)'
            );
            $requete->execute([
                'code_postal' => $codePostal,
                'latitude' => $coordonnees['latitude'],
                'longitude' => $coordonnees['longitude'],
            ]);

            return $coordonnees;
        } finally {
            flock($verrou, LOCK_UN);
            fclose($verrou);
        }
    }

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    private function chercherEnCache(string $codePostal): ?array
    {
        $requete = $this->bdd->prepare(
            'SELECT latitude, longitude
             FROM geolocalisation_code_postal
             WHERE code_postal = :code_postal'
        );
        $requete->execute(['code_postal' => $codePostal]);
        $coordonnees = $requete->fetch(PDO::FETCH_ASSOC);

        if ($coordonnees === false) {
            return null;
        }

        return [
            'latitude' => (float) $coordonnees['latitude'],
            'longitude' => (float) $coordonnees['longitude'],
        ];
    }

    /**
     * @param resource $verrou
     */
    private function attendreLimiteDeRequetes($verrou): void
    {
        rewind($verrou);
        $derniereRequete = stream_get_contents($verrou);
        $tempsEcoule = is_string($derniereRequete) && is_numeric(trim($derniereRequete))
            ? microtime(true) - (float) trim($derniereRequete)
            : 1.0;

        if ($tempsEcoule < 1.0) {
            usleep((int) ((1.0 - $tempsEcoule) * 1000000));
        }
    }

    /**
     * @param resource $verrou
     */
    private function enregistrerHeureRequete($verrou): void
    {
        rewind($verrou);
        ftruncate($verrou, 0);
        fwrite($verrou, (string) microtime(true));
        fflush($verrou);
    }

    /**
     * @return array{latitude: float, longitude: float}
     */
    private function interrogerService(string $codePostal): array
    {
        $service = getenv('GEOCODER_URL');
        if (!is_string($service) || trim($service) === '') {
            $service = self::SERVICE_PAR_DEFAUT;
        }

        $userAgent = getenv('GEOCODER_USER_AGENT');
        if (!is_string($userAgent) || trim($userAgent) === '') {
            $userAgent = 'ProxiProf/1.0';
        }
        $userAgent = preg_replace('/[\r\n]+/', ' ', $userAgent);

        $partiesService = parse_url($service);
        if (
            !is_array($partiesService)
            || !isset($partiesService['scheme'], $partiesService['host'])
            || !in_array(strtolower($partiesService['scheme']), ['http', 'https'], true)
        ) {
            throw new GeocodageException('Le service de localisation est mal configuré.');
        }

        $url = $service . (str_contains($service, '?') ? '&' : '?') . http_build_query([
            'postalcode' => $codePostal,
            'countrycodes' => 'fr',
            'format' => 'jsonv2',
            'limit' => 1,
        ]);
        $contexte = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 5,
                'ignore_errors' => true,
                'header' => "User-Agent: {$userAgent}\r\nAccept: application/json\r\n",
            ],
        ]);

        $reponse = @file_get_contents($url, false, $contexte);
        $entetes = $http_response_header ?? [];
        $statutHttp = $entetes[0] ?? '';
        if (
            !is_string($reponse)
            || strlen($reponse) > 65536
            || preg_match('/\s2\d{2}\s/', $statutHttp) !== 1
        ) {
            error_log('Le service de géolocalisation a échoué ou a retourné une réponse invalide.');
            throw new GeocodageException('Impossible de déterminer ce code postal pour le moment. Veuillez réessayer.');
        }

        try {
            $resultats = json_decode($reponse, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            error_log('La réponse du service de géolocalisation ne contient pas de JSON valide.');
            throw new GeocodageException('Impossible de déterminer ce code postal pour le moment. Veuillez réessayer.', 0, $exception);
        }

        $premierResultat = is_array($resultats) && isset($resultats[0]) && is_array($resultats[0])
            ? $resultats[0]
            : [];
        $latitude = $premierResultat['lat'] ?? null;
        $longitude = $premierResultat['lon'] ?? null;
        if (
            !is_numeric($latitude)
            || !is_numeric($longitude)
            || (float) $latitude < -90
            || (float) $latitude > 90
            || (float) $longitude < -180
            || (float) $longitude > 180
        ) {
            throw new GeocodageException('Aucune localisation n’a été trouvée pour ce code postal.');
        }

        return [
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
        ];
    }
}
