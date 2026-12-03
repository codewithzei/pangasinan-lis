<?php

class DocumentReturnService
{
    private const INITIAL_PHASES = ['RECEIVING', 'ADMIN'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Resolve the phase and original sender for a return from an inbox.
     *
     * SP Secretary, Plenary, and Committee returns go to the initial
     * Receiving/Admin office.
     *
     * @return array{0:string,1:int} [phase, active sender user id or 0]
     */
    public function resolveDestination(int $documentId, string $currentPhase): array
    {
        if (in_array($currentPhase, ['SP_SECRETARY', 'PLENARY', 'COMMITTEE'], true)) {
            return $this->resolveInitialOffice($documentId);
        }

        throw new RuntimeException('This inbox does not support returning documents.');
    }

    /**
     * Resolve the first Receiving/Admin office that routed or received the document.
     *
     * @return array{0:string,1:int} [phase, active sender user id or 0]
     */
    private function resolveInitialOffice(int $documentId): array
    {
        $routeStmt = $this->pdo->prepare("
            SELECT from_phase, routed_by
            FROM document_routes
            WHERE document_id = ?
              AND from_phase IN ('RECEIVING', 'ADMIN')
              AND to_phase <> from_phase
            ORDER BY created_at ASC, id ASC
            LIMIT 1
        ");
        $routeStmt->execute([$documentId]);
        $route = $routeStmt->fetch(PDO::FETCH_ASSOC);

        if ($route && in_array($route['from_phase'], self::INITIAL_PHASES, true)) {
            return [(string) $route['from_phase'], $this->activeUserId((int) ($route['routed_by'] ?? 0))];
        }

        $assignmentStmt = $this->pdo->prepare("
            SELECT phase, assigned_by
            FROM document_assignments
            WHERE document_id = ?
              AND phase IN ('RECEIVING', 'ADMIN')
            ORDER BY created_at ASC, id ASC
            LIMIT 1
        ");
        $assignmentStmt->execute([$documentId]);
        $assignment = $assignmentStmt->fetch(PDO::FETCH_ASSOC);

        if ($assignment && in_array($assignment['phase'], self::INITIAL_PHASES, true)) {
            return [
                (string) $assignment['phase'],
                $this->activeUserId((int) ($assignment['assigned_by'] ?? 0)),
            ];
        }

        throw new RuntimeException(
            'The original Admin or Receiving office could not be determined from this document routing history.'
        );
    }

    private function activeUserId(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }

        $stmt = $this->pdo->prepare("
            SELECT id
            FROM user_accounts
            WHERE id = ?
              AND status = 'active'
              AND is_deleted = 0
            LIMIT 1
        ");
        $stmt->execute([$userId]);

        return $stmt->fetchColumn() ? $userId : 0;
    }
}
