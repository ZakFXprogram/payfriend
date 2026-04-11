<?php

namespace App\Services;

use PDO;

class DebtSimplifier
{
    /**
     * Calculate net balance for each member in a project.
     * Positive = is owed money (paid more than their share)
     * Negative = owes money (paid less than their share)
     */
    public static function calculateBalances(PDO $db, int $projectId): array
    {
        $stmt = $db->prepare('SELECT user_id FROM project_members WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $members = array_column($stmt->fetchAll(), 'user_id');

        $balances = [];
        foreach ($members as $uid) {
            $balances[$uid] = 0.0;
        }

        $stmt = $db->prepare('SELECT id, paid_by, amount FROM expenses WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $expenses = $stmt->fetchAll();

        foreach ($expenses as $expense) {
            $paidBy = $expense['paid_by'];
            if (isset($balances[$paidBy])) {
                $balances[$paidBy] += $expense['amount'];
            }

            $stmt2 = $db->prepare('SELECT user_id, amount FROM expense_splits WHERE expense_id = ?');
            $stmt2->execute([$expense['id']]);
            $splits = $stmt2->fetchAll();

            foreach ($splits as $split) {
                if (isset($balances[$split['user_id']])) {
                    $balances[$split['user_id']] -= $split['amount'];
                }
            }
        }

        $stmt = $db->prepare('SELECT from_user_id, to_user_id, amount FROM debt_settlements WHERE project_id = ? AND status = ?');
        $stmt->execute([$projectId, 'confirmed']);
        $confirmedSettlements = $stmt->fetchAll();

        foreach ($confirmedSettlements as $s) {
            if (isset($balances[$s['from_user_id']])) {
                $balances[$s['from_user_id']] += $s['amount'];
            }
            if (isset($balances[$s['to_user_id']])) {
                $balances[$s['to_user_id']] -= $s['amount'];
            }
        }

        return $balances;
    }

    /**
     * Calculate pairwise net debts between users.
     * Returns array of ['from' => id, 'to' => id, 'amount' => float]
     * Each pair appears at most once, with the net amount.
     * Example: if A owes B 23€ and B owes A 12.50€, result is A owes B 10.50€
     */
    public static function calculatePairwiseDebts(PDO $db, int $projectId): array
    {
        // Build gross pairwise debts from expenses
        $pairDebts = []; // [fromId][toId] = gross amount

        $stmt = $db->prepare('SELECT id, paid_by FROM expenses WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $expenses = $stmt->fetchAll();

        foreach ($expenses as $expense) {
            $paidBy = $expense['paid_by'];

            $stmt2 = $db->prepare('SELECT user_id, amount FROM expense_splits WHERE expense_id = ?');
            $stmt2->execute([$expense['id']]);
            $splits = $stmt2->fetchAll();

            foreach ($splits as $split) {
                if ((int)$split['user_id'] !== (int)$paidBy) {
                    $from = (int)$split['user_id'];
                    $to = (int)$paidBy;
                    if (!isset($pairDebts[$from][$to])) {
                        $pairDebts[$from][$to] = 0.0;
                    }
                    $pairDebts[$from][$to] += (float)$split['amount'];
                }
            }
        }

        // Subtract confirmed settlements (reduce debt from->to)
        $stmt = $db->prepare('SELECT from_user_id, to_user_id, amount FROM debt_settlements WHERE project_id = ? AND status = ?');
        $stmt->execute([$projectId, 'confirmed']);
        $confirmedSettlements = $stmt->fetchAll();

        foreach ($confirmedSettlements as $s) {
            $from = (int)$s['from_user_id'];
            $to = (int)$s['to_user_id'];
            if (!isset($pairDebts[$from][$to])) {
                $pairDebts[$from][$to] = 0.0;
            }
            $pairDebts[$from][$to] -= (float)$s['amount'];
        }

        // Net out mutual debts between each pair
        $result = [];
        $processed = [];

        foreach ($pairDebts as $from => $tos) {
            foreach ($tos as $to => $amount) {
                $key = min($from, $to) . '-' . max($from, $to);
                if (isset($processed[$key])) continue;
                $processed[$key] = true;

                $reverseAmount = $pairDebts[$to][$from] ?? 0.0;
                $net = $amount - $reverseAmount;

                if ($net > 0.01) {
                    $result[] = ['from' => $from, 'to' => $to, 'amount' => round($net, 2)];
                } elseif ($net < -0.01) {
                    $result[] = ['from' => $to, 'to' => $from, 'amount' => round(abs($net), 2)];
                }
            }
        }

        return $result;
    }

    /**
     * Calculate total owed to a user and total user owes across all their projects.
     * Returns ['owed' => float, 'owes' => float]
     */
    public static function calculateUserTotals(PDO $db, int $userId): array
    {
        $owed = 0.0; // what others owe me
        $owes = 0.0; // what I owe others

        // Get all projects the user is in
        $stmt = $db->prepare('SELECT project_id FROM project_members WHERE user_id = ?');
        $stmt->execute([$userId]);
        $projectIds = array_column($stmt->fetchAll(), 'project_id');

        foreach ($projectIds as $projectId) {
            $debts = self::calculatePairwiseDebts($db, (int)$projectId);
            foreach ($debts as $d) {
                if ((int)$d['to'] === $userId) {
                    $owed += $d['amount'];
                }
                if ((int)$d['from'] === $userId) {
                    $owes += $d['amount'];
                }
            }
        }

        return ['owed' => round($owed, 2), 'owes' => round($owes, 2)];
    }
}
