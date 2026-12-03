<?php

class ChecklistDocumentTypeSeeder extends Seeder
{
    public function run(): void
    {
        $linksByChecklist = [
            'Transmittal Letter' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
                'Municipal/City Appropriation Ordinance for Supplemental Budget',
                'Municipal/City Ordinance',
                'Municipal/City Resolution',
                'Provincial Appropriation Ordinance for Annual Budget',
                'Provincial Appropriation Ordinance for Supplemental Budget',
                'Provincial Ordinance',
            ],
            'Certificate Posting' => [
                'Municipal/City Ordinance',
                'Provincial Ordinance',
            ],
            'Annual Budget for Calendar Year' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
                'Provincial Appropriation Ordinance for Annual Budget',
            ],
            'Appropriation Number' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
                'Provincial Appropriation Ordinance for Annual Budget',
            ],
            'Municipal/City Ordinance' => [
                'Municipal/City Ordinance',
            ],
            'Publication/Affidavit of Publication' => [
                'Municipal/City Ordinance',
                'Provincial Ordinance',
            ],
            'Minutes of Public Hearing' => [
                'Municipal/City Ordinance',
                'Municipal/City Resolution',
            ],
            'Attendance Sheet' => [
                'Municipal/City Appropriation Ordinance for Supplemental Budget',
                'Municipal/City Ordinance',
                'Municipal/City Resolution',
            ],
            'Copy of Old Ordinance' => [
                'Municipal/City Ordinance',
            ],
            'Certification from Local Finance Committee (LFC)' => [
                'Municipal/City Ordinance',
            ],
            'Endorsement from Department of Human Settlements and Urban Development (DHSUD)' => [
                'Municipal/City Ordinance',
            ],
            'Sangguniang Bayan (SB) Resolution' => [
                'Municipal/City Ordinance',
            ],
            'Department of Agriculture (DA) Certification for Land Use' => [
                'Municipal/City Ordinance',
            ],
            'Department of Agrarian Reform (DAR) Certification' => [
                'Municipal/City Ordinance',
            ],
            'Transfer Certificate of Title (TCT)' => [
                'Municipal/City Ordinance',
            ],
            'Declaration of Real Property' => [
                'Municipal/City Ordinance',
            ],
            'Appropriation Ordinance Number' => [
                'Municipal/City Appropriation Ordinance for Supplemental Budget',
                'Provincial Appropriation Ordinance for Supplemental Budget',
            ],
            'Supplemental Budget Number' => [
                'Municipal/City Appropriation Ordinance for Supplemental Budget',
                'Provincial Appropriation Ordinance for Supplemental Budget',
            ],
            'Appropriation Ordinance' => [
                'Municipal/City Appropriation Ordinance for Supplemental Budget',
            ],
            'Land Bank of the Philippines (LBP) Form/Source of Fund' => [
                'Municipal/City Appropriation Ordinance for Supplemental Budget',
            ],
            'Resolution Number' => [
                'Municipal/City Appropriation Ordinance for Supplemental Budget',
                'Municipal/City Resolution',
            ],
            'Supplemental Investment Program (SIP) Form' => [
                'Municipal/City Appropriation Ordinance for Supplemental Budget',
                'Municipal/City Resolution',
            ],
            'Municipal Development Council (MDC) Resolution' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
                'Municipal/City Appropriation Ordinance for Supplemental Budget',
                'Municipal/City Resolution',
                'Provincial Appropriation Ordinance for Annual Budget',
            ],
            'Table of Contents' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
                'Provincial Appropriation Ordinance for Annual Budget',
            ],
            'Budget Message' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
                'Provincial Appropriation Ordinance for Annual Budget',
            ],
            'Plantilla of Personnel' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
            ],
            'Budget Review Matrix' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
                'Provincial Tax Ordinance',
            ],
            'Local Expenditure Program' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
            ],
            'Annual Investment Plan (AIP)' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
                'Provincial Appropriation Ordinance for Annual Budget',
            ],
            'Department of Interior and Local Government (DILG) approved GAD Plan' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
                'Provincial Appropriation Ordinance for Annual Budget',
            ],
            'Office of City Defense (OCD) Certification' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
                'Provincial Appropriation Ordinance for Annual Budget',
            ],
            'Peace and Order Plan' => [
                'Provincial Appropriation Ordinance for Annual Budget',
            ],
            'PPAs/Plans' => [
                'Municipal/City Appropriation Ordinance for Annual Budget',
                'Provincial Appropriation Ordinance for Annual Budget',
            ],
            'Executive Committee Resolution' => [
                'Provincial Appropriation Ordinance for Supplemental Budget',
            ],
            'Attachments' => [
                'Communication',
                'Provincial Appropriation Ordinance for Supplemental Budget',
            ],
            'Agency/Office' => [
                'Communication',
            ],
            'Subject Matter' => [
                'Communication',
            ],
            'Memorandum of Agreement (MOA)' => [
                'Communication',
                'Provincial Resolution',
            ],
            'Endorsement Letter' => [
                'Provincial Ordinance',
                'Provincial Resolution',
                'Provincial Tax Ordinance',
            ],
            'Opinion' => [
                'Communication',
                'Provincial Resolution',
            ],
            'Legal Opinion' => [
                'Provincial Ordinance',
            ],
            'Certification of Availability of Funds' => [
                'Provincial Tax Ordinance',
            ],
            'Resolution' => [
                'Provincial Resolution',
            ],
            'Draft Memorandum of Agreement (MOA)' => [
                'Provincial Resolution',
            ],
            'Draft Ordinance' => [
                'Provincial Ordinance',
            ],
            'Details' => [
                'Administrative Cases',
            ],
        ];

        $checklistNames = array_keys($linksByChecklist);
        $documentTypeNames = array_values(array_unique(array_merge(...array_values($linksByChecklist))));
        $checklistIds = $this->loadIdsByName('checklists', $checklistNames);
        $documentTypeIds = $this->loadIdsByName('document_types', $documentTypeNames);

        $now = date('Y-m-d H:i:s');
        $links = [];
        foreach ($linksByChecklist as $checklistName => $linkedDocumentTypes) {
            foreach ($linkedDocumentTypes as $index => $documentTypeName) {
                $links[] = [
                    'checklist_id' => $checklistIds[$checklistName],
                    'document_type_id' => $documentTypeIds[$documentTypeName],
                    'is_required' => 0,
                    'sort_order' => $index + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        $this->insertOrIgnore('checklist_document_types', $links);

        $updateStmt = $this->pdo->prepare(
            'UPDATE checklist_document_types SET is_required = 0 WHERE checklist_id = ? AND document_type_id = ?'
        );
        foreach ($links as $link) {
            $updateStmt->execute([$link['checklist_id'], $link['document_type_id']]);
        }

        echo "  Seeded " . count($links) . " optional checklist document type links" . PHP_EOL;
    }

    private function loadIdsByName(string $table, array $names): array
    {
        $placeholders = implode(', ', array_fill(0, count($names), '?'));
        $stmt = $this->pdo->prepare("SELECT id, name FROM `{$table}` WHERE name IN ({$placeholders})");
        $stmt->execute($names);

        $idsByName = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $idsByName[$row['name']] = (int) $row['id'];
        }

        $missingNames = array_diff($names, array_keys($idsByName));
        if ($missingNames) {
            throw new RuntimeException(
                "Cannot seed checklist document types; missing {$table}: " . implode(', ', $missingNames)
            );
        }

        return $idsByName;
    }
}
