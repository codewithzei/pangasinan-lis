<?php

class SpMemberSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $members = [
            // Vice Governor first
            [
                'first_name'  => 'Mark Ronald',
                'middle_name' => 'DG.',
                'last_name'   => 'Lambino',
                'suffix'      => null,
                'position'    => 'Vice Governor',
                'district'    => '4th District',
                'sort_order'  => 1,
                'profile_slug' => 'mark-ronald-dg-lambino',
            ],
            // Board Members — alphabetical by last name
            [
                'first_name'  => 'Apolonia',
                'middle_name' => 'DG.',
                'last_name'   => 'Bacay',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '1st District',
                'sort_order'  => 2,
            ],
            [
                'first_name'  => 'Sheila Marie',
                'middle_name' => null,
                'last_name'   => 'Baniqued',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '3rd District',
                'sort_order'  => 3,
            ],
            [
                'first_name'  => 'Noel',
                'middle_name' => null,
                'last_name'   => 'Bince',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '6th District',
                'sort_order'  => 4,
            ],
            [
                'first_name'  => 'Philip Theodore',
                'middle_name' => null,
                'last_name'   => 'Cruz',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '2nd District',
                'sort_order'  => 5,
            ],
            [
                'first_name'  => 'Marinor',
                'middle_name' => null,
                'last_name'   => 'De Guzman',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '4th District',
                'sort_order'  => 6,
            ],
            [
                'first_name'  => 'Jerome Vic',
                'middle_name' => null,
                'last_name'   => 'Espino',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '1st District',
                'sort_order'  => 7,
            ],
            [
                'first_name'  => 'Napoleon',
                'middle_name' => null,
                'last_name'   => 'Fontelera',
                'suffix'      => 'Jr.',
                'position'    => 'Board Member',
                'district'    => '1st District',
                'sort_order'  => 8,
            ],
            [
                'first_name'  => 'Haidee',
                'middle_name' => null,
                'last_name'   => 'Pacheco',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '2nd District',
                'sort_order'  => 9,
            ],
            [
                'first_name'  => 'Rosary Gracia',
                'middle_name' => null,
                'last_name'   => 'Perez-Tababa',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '5th District',
                'sort_order'  => 10,
            ],
            [
                'first_name'  => 'Salvador',
                'middle_name' => null,
                'last_name'   => 'Perez',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '6th District',
                'sort_order'  => 11,
            ],
            [
                'first_name'  => 'Jerry Agerico',
                'middle_name' => null,
                'last_name'   => 'Rosario',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '4th District',
                'sort_order'  => 12,
            ],
            [
                'first_name'  => 'Carlyon',
                'middle_name' => null,
                'last_name'   => 'Sison',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '1st District',
                'sort_order'  => 13,
            ],
            [
                'first_name'  => 'Nichol Jan Louie',
                'middle_name' => null,
                'last_name'   => 'Sison',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '5th District',
                'sort_order'  => 14,
            ],
            [
                'first_name'  => 'Vici',
                'middle_name' => null,
                'last_name'   => 'Ventanilla',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '3rd District',
                'sort_order'  => 15,
            ],
            [
                'first_name'  => 'Jeanne Jinky',
                'middle_name' => null,
                'last_name'   => 'Zaplan',
                'suffix'      => null,
                'position'    => 'Board Member',
                'district'    => '1st District',
                'sort_order'  => 16,
            ],
        ];

        $profileSlugs = [
            'Apolonia|Bacay' => 'apolonia-dg-bacay',
            'Sheila Marie|Baniqued' => 'shiela-f-baniqued',
            'Napoleon|Fontelera' => 'napoleon-c-fontelera-jr',
            'Haidee|Pacheco' => 'haidee-s-pacheco',
            'Philip Theodore|Cruz' => 'philip-theodore-e-cruz',
            'Vici|Ventanilla' => 'vici-c-ventanilla',
            'Jerry Agerico|Rosario' => 'jerry-agerico-b-rosario',
            'Marinor|De Guzman' => 'marinor-b-de-guzman',
            'Nichol Jan Louie|Sison' => 'nicholi-jan-louie-q-sison',
            'Noel|Bince' => 'hon-noel-fernando-r-bince-jr',
        ];
        $profileMiddleNames = [
            'apolonia-dg-bacay' => 'DG.',
            'shiela-f-baniqued' => 'F.',
            'napoleon-c-fontelera-jr' => 'C.',
            'haidee-s-pacheco' => 'S.',
            'philip-theodore-e-cruz' => 'E.',
            'vici-c-ventanilla' => 'C.',
            'jerry-agerico-b-rosario' => 'B.',
            'marinor-b-de-guzman' => 'B.',
            'nicholi-jan-louie-q-sison' => 'Q.',
            'hon-noel-fernando-r-bince-jr' => 'Fernando R.',
        ];

        foreach ($members as &$member) {
            $member['profile_slug'] = $profileSlugs[$member['first_name'] . '|' . $member['last_name']] ?? null;
            if ($member['profile_slug'] !== null) {
                $member['middle_name'] = $profileMiddleNames[$member['profile_slug']] ?? $member['middle_name'];
            }
        }
        unset($member);

        $members = array_merge($members, [
            [
                'first_name' => 'Rosalina',
                'middle_name' => 'C.',
                'last_name' => 'Apaga',
                'suffix' => null,
                'position' => 'Board Member',
                'district' => '5th District',
                'sort_order' => 17,
                'profile_slug' => 'rosalina-c-apaga',
            ],
            [
                'first_name' => 'Ranjit',
                'middle_name' => 'R.',
                'last_name' => 'Shahani',
                'suffix' => null,
                'position' => 'Board Member',
                'district' => '6th District',
                'sort_order' => 18,
                'profile_slug' => 'ranjit-r-shahani',
            ],
            [
                'first_name' => 'Raul',
                'middle_name' => null,
                'last_name' => 'Sabangan',
                'suffix' => null,
                'position' => 'Board Member',
                'district' => null,
                'sort_order' => 19,
                'profile_slug' => 'raul-ramirez-sabangan',
                'membership_type' => 'ex_officio',
            ],
            [
                'first_name' => 'Martin Raul',
                'middle_name' => 'S.',
                'last_name' => 'Sision',
                'suffix' => 'II',
                'position' => 'Board Member',
                'district' => null,
                'sort_order' => 20,
                'profile_slug' => 'hon-martin-raul-s-sision-ii',
                'membership_type' => 'ex_officio',
            ],
            [
                'first_name' => 'Joyce',
                'middle_name' => null,
                'last_name' => 'Fernandez',
                'suffix' => null,
                'position' => 'Sectoral Representative',
                'district' => null,
                'sort_order' => 21,
                'profile_slug' => 'joyce-fernandez',
                'membership_type' => 'sectoral',
            ],
            [
                'first_name' => 'Verna',
                'middle_name' => 'T.',
                'last_name' => 'Nava-Perez',
                'suffix' => null,
                'position' => 'Sangguniang Panlalawigan Secretariat',
                'district' => null,
                'sort_order' => 22,
                'profile_slug' => 'verna-t-nava-perez',
                'membership_type' => 'secretariat',
            ],
        ]);

        $publicMembersBySlug = [];
        foreach (require __DIR__ . '/../../app/data/public_board_members.php' as $publicMember) {
            $publicSlug = pathinfo((string) $publicMember['image_path'], PATHINFO_FILENAME);
            $publicMembersBySlug[$publicSlug] = $publicMember;
        }
        $profileDetails = require __DIR__ . '/../../app/data/public_member_profiles.php';
        $encodeProfile = static function ($value): ?string {
            if ($value === null || $value === []) {
                return null;
            }

            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($encoded === false) {
                throw new RuntimeException('Failed to encode SP member profile data: ' . json_last_error_msg());
            }

            return $encoded;
        };

        $districtStmt = $this->pdo->prepare("SELECT id FROM districts WHERE name = ? LIMIT 1");

        $rows = [];
        foreach ($members as $member) {
            $district = null;
            if ($member['district'] !== null) {
                $districtStmt->execute([$member['district']]);
                $district = $districtStmt->fetch();
            }

            if ($member['district'] !== null && !$district) {
                echo "   SKIP {$member['first_name']} {$member['last_name']}: District '{$member['district']}' not found." . PHP_EOL;
                continue;
            }

            $profileSlug = $member['profile_slug'] ?? null;
            $publicMember = $profileSlug !== null ? ($publicMembersBySlug[$profileSlug] ?? []) : [];
            $profile = $profileSlug !== null ? ($profileDetails[$profileSlug] ?? []) : [];
            $rows[] = [
                'first_name'  => $member['first_name'],
                'middle_name' => $member['middle_name'],
                'last_name'   => $member['last_name'],
                'suffix'      => $member['suffix'],
                'photo_path'  => $publicMember['image_path'] ?? null,
                'profile_slug' => $profileSlug,
                'representation' => $publicMember['representation'] ?? null,
                'biography' => $encodeProfile($profile['biography'] ?? null),
                'education' => $encodeProfile($profile['education'] ?? null),
                'experience' => $encodeProfile($profile['experience'] ?? null),
                'committees' => $encodeProfile($profile['committees'] ?? null),
                'position'    => $member['position'],
                'membership_type' => $member['membership_type'] ?? 'board',
                'district_id' => $district['id'] ?? null,
                'sort_order'  => $member['sort_order'],
                'is_active'   => 1,
                'is_deleted'  => 0,
                'deleted_at'  => null,
                'deleted_by'  => null,
                'created_by'  => 1,
                'updated_by'  => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ];

            echo "   Queued: {$member['first_name']} {$member['last_name']} ({$member['position']} - {$member['district']})" . PHP_EOL;
        }

        if ($rows !== []) {
            $columns = array_keys($rows[0]);
            $columnList = implode(', ', array_map(static fn(string $column): string => "`{$column}`", $columns));
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $insertStmt = $this->pdo->prepare("INSERT INTO sp_members ({$columnList}) VALUES ({$placeholders})");
            $findBySlugStmt = $this->pdo->prepare("
                SELECT sp_member_id
                FROM sp_members
                WHERE profile_slug = ?
                LIMIT 1
            ");
            $findByNameStmt = $this->pdo->prepare("
                SELECT sp_member_id
                FROM sp_members
                WHERE first_name = ?
                  AND last_name = ?
                  AND COALESCE(suffix, '') = COALESCE(?, '')
                  AND is_deleted = 0
                ORDER BY sp_member_id
                LIMIT 1
            ");
            $updateStmt = $this->pdo->prepare("
                UPDATE sp_members
                SET middle_name = ?,
                    profile_slug = ?,
                    photo_path = ?,
                    representation = ?,
                    biography = ?,
                    education = ?,
                    experience = ?,
                    committees = ?
                WHERE sp_member_id = ?
            ");

            foreach ($rows as $row) {
                $memberId = false;
                if ($row['profile_slug'] !== null) {
                    $findBySlugStmt->execute([$row['profile_slug']]);
                    $memberId = $findBySlugStmt->fetchColumn();
                }

                if ($memberId === false) {
                    $findByNameStmt->execute([$row['first_name'], $row['last_name'], $row['suffix']]);
                    $memberId = $findByNameStmt->fetchColumn();
                }

                if ($memberId === false) {
                    $insertStmt->execute(array_values($row));
                    continue;
                }

                if ($row['profile_slug'] === null) {
                    continue;
                }

                $updateStmt->execute([
                    $row['middle_name'],
                    $row['profile_slug'],
                    $row['photo_path'],
                    $row['representation'],
                    $row['biography'],
                    $row['education'],
                    $row['experience'],
                    $row['committees'],
                    $memberId,
                ]);
            }

            $viceGovernorStmt = $this->pdo->prepare("
                SELECT sp_member_id, profile_slug, is_deleted
                FROM sp_members
                WHERE first_name = 'Mark Ronald'
                  AND last_name = 'Lambino'
                ORDER BY is_deleted ASC, sp_member_id ASC
            ");
            $viceGovernorStmt->execute();
            $viceGovernorRows = $viceGovernorStmt->fetchAll();

            if ($viceGovernorRows !== []) {
                $keepViceGovernorId = (int) $viceGovernorRows[0]['sp_member_id'];

                $viceGovernorPublicMember = $publicMembersBySlug['mark-ronald-dg-lambino'] ?? [];
                $viceGovernorProfile = $profileDetails['mark-ronald-dg-lambino'] ?? [];

                $keepViceGovernorStmt = $this->pdo->prepare("
                    UPDATE sp_members
                    SET middle_name = 'DG.',
                        profile_slug = 'mark-ronald-dg-lambino',
                        photo_path = ?,
                        representation = ?,
                        biography = ?,
                        education = ?,
                        experience = ?,
                        committees = ?,
                        position = 'Vice Governor',
                        membership_type = 'board',
                        is_active = 1,
                        is_deleted = 0,
                        deleted_at = NULL,
                        updated_at = ?
                    WHERE sp_member_id = ?
                ");
                $keepViceGovernorStmt->execute([
                    $viceGovernorPublicMember['image_path'] ?? null,
                    $viceGovernorPublicMember['representation'] ?? null,
                    $encodeProfile($viceGovernorProfile['biography'] ?? null),
                    $encodeProfile($viceGovernorProfile['education'] ?? null),
                    $encodeProfile($viceGovernorProfile['experience'] ?? null),
                    $encodeProfile($viceGovernorProfile['committees'] ?? null),
                    $now,
                    $keepViceGovernorId,
                ]);

                $retireViceGovernorStmt = $this->pdo->prepare("
                    UPDATE sp_members
                    SET profile_slug = NULL,
                        is_active = 0,
                        is_deleted = 1,
                        deleted_at = COALESCE(deleted_at, ?),
                        updated_at = ?
                    WHERE sp_member_id = ?
                ");
                foreach ($viceGovernorRows as $viceGovernorRow) {
                    if ((int) $viceGovernorRow['sp_member_id'] !== $keepViceGovernorId) {
                        $retireViceGovernorStmt->execute([$now, $now, (int) $viceGovernorRow['sp_member_id']]);
                    }
                }
            }

            $activeTermId = $this->pdo->query("
                SELECT id
                FROM terms
                WHERE is_active = 1
                  AND is_deleted = 0
                ORDER BY start_date DESC, id DESC
                LIMIT 1
            ")->fetchColumn();

            if ($activeTermId !== false) {
                $assignStmt = $this->pdo->prepare("
                    INSERT IGNORE INTO term_legislators
                        (term_id, sp_member_id, date_assigned, created_by, updated_by)
                    VALUES (?, ?, CURDATE(), 1, 1)
                ");

                foreach ($rows as $row) {
                    $memberIdStmt = $this->pdo->prepare("
                        SELECT sp_member_id
                        FROM sp_members
                        WHERE profile_slug = ?
                          AND is_active = 1
                          AND is_deleted = 0
                        LIMIT 1
                    ");
                    $memberIdStmt->execute([$row['profile_slug']]);
                    $memberId = $memberIdStmt->fetchColumn();

                    if ($memberId !== false) {
                        $assignStmt->execute([(int) $activeTermId, (int) $memberId]);
                    }
                }
            }
        }

        echo "  Processed " . count($rows) . " SP members." . PHP_EOL;
    }
}
