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
        // Get all members
        $stmt = $db->prepare('SELECT user_id FROM project_members WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $members = array_column($stmt->fetchAll(), 'user_id');

        $balances = [];
        foreach ($members as $uid) {
            $balances[$uid] = 0.0;
        }

        // Get all expenses in the project
        $stmt = $db->prepare('SELECT id, paid_by, amount FROM expenses WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $expenses = $stmt->fetchAll();

        foreach ($expenses as $expense) {
            $paidBy = $expense['paid_by'];

            // The payer is owed the full amount
            if (isset($balances[$paidBy])) {
                $balances[$paidBy] += $expense['amount'];
            }

            // Get splits for this expense
            $stmt2 = $db->prepare('SELECT user_id, amount FROM expense_splits WHERE expense_id = ?');
            $stmt2->execute([$expense['id']]);
            $splits = $stmt2->fetchAll();

            // Each person in the split owes their share
            foreach ($splits as $split) {
                if (isset($balances[$split['user_id']])) {
                    $balances[$split['user_id']] -= $split['amount'];
                }
            }
        }

        // Subtract confirmed settlements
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
     * Simplify debts using a greedy algorithm.
     * Returns an array of settlements: ['from' => id, 'to' => id, 'amount' => float]
     *
     * Algorithm:
     * 1. Find the person who owes the most (most negative balance)
     * 2. Find the person who is owed the most (most positive balance)
     * 3. Transfer the minimum of |debt| and |credit| between them
     * 4. Repeat until all balances are ~0
     */
    public static function simplifyDebts(array $balances): array
    {
        $settlements = [];

        // Filter out zero balances
        $remaining = array_filter($balances, fn($b) => abs($b) > 0.01);

        while (count($remaining) > 1) {
            // Find max creditor and max debtor
            $maxCreditor = null;
            $maxCreditorAmount = 0;
            $maxDebtor = null;
            $maxDebtorAmount = 0;

            foreach ($remaining as $uid => $balance) {
                if ($balance > $maxCreditorAmount) {
                    $maxCreditor = $uid;
                    $maxCreditorAmount = $balance;
                }
                if ($balance < $maxDebtorAmount) {
                    $maxDebtor = $uid;
                    $maxDebtorAmount = $balance;
                }
            }

            if ($maxCreditor === null || $maxDebtor === null) {
                break;
            }

            // Transfer amount
            $amount = min($maxCreditorAmount, abs($maxDebtorAmount));
            $amount = round($amount, 2);

            if ($amount > 0.01) {
                $settlements[] = [
                    'from' => $maxDebtor,
                    'to'   => $maxCreditor,
                    'amount' => $amount,
                ];
            }

            $remaining[$maxCreditor] -= $amount;
            $remaining[$maxDebtor] += $amount;

            // Remove settled balances
            $remaining = array_filter($remaining, fn($b) => abs($b) > 0.01);
        }

        return $settlements;
    }
}
