<?php

namespace App\Enums;

/**
 * Why a raw material's stock moved.
 *
 * The first four mirror the columns the materials report prints, which is the
 * point: recording a movement is now the only thing that touches those
 * counters, so the report and the shelf can't drift apart. `Correction`
 * reconciles a physical count and `Reversal` undoes an earlier entry.
 * `Received` is stock coming in on a purchase order delivery
 * (PurchaseOrderReceiving); it fills no bucket, and only moving the order
 * back takes it off again.
 *
 * `Reserved` is the odd one out. Approving an order takes its materials off
 * the shelf so a second order can't be promised the same stock, but nothing
 * has been made yet — so it moves stock without filling a bucket. Staff
 * starting production turns it into `Consumed`, which is the point the
 * materials report should start saying it was used up.
 */
enum StockMovementReason: string
{
    case Reserved = 'reserved';
    case Consumed = 'consumed';
    case Damaged = 'damaged';
    case Sponsored = 'sponsored';
    case OnDisplay = 'on_display';
    case Correction = 'correction';
    case Reversal = 'reversal';
    case Received = 'received';

    public function label(): string
    {
        return match ($this) {
            self::Reserved => 'Reserved for an approved order',
            self::Consumed => 'Consumed in production',
            self::Damaged => 'Damaged / spoiled',
            self::Sponsored => 'Sponsored / given away',
            self::OnDisplay => 'Moved to display',
            self::Correction => 'Stock correction',
            self::Reversal => 'Reversal',
            self::Received => 'Received on a purchase order',
        };
    }

    /**
     * Short form for table cells and badges.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Reserved => 'Reserved',
            self::Consumed => 'Consumed',
            self::Damaged => 'Damaged',
            self::Sponsored => 'Sponsored',
            self::OnDisplay => 'On Display',
            self::Correction => 'Correction',
            self::Reversal => 'Reversal',
            self::Received => 'Received',
        };
    }

    public function hint(): string
    {
        return match ($this) {
            self::Reserved => 'Set aside for an approved order. Off the shelf, but not used up until production starts.',
            self::Consumed => 'Used up making something. Leaves the shelf for good.',
            self::Damaged => 'Spoiled, broken or unusable. Leaves the shelf for good.',
            self::Sponsored => 'Donated or handed to a sponsor. Leaves the shelf for good.',
            self::OnDisplay => 'Shown in the showroom. Still owned, so stock is unchanged.',
            self::Correction => 'Reconcile against a physical count. Enter the counted total.',
            self::Reversal => 'Undoes an earlier movement.',
            self::Received => 'Came in on a purchase order delivery. Moving the order back takes it off again.',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Reserved => 'bi-bookmark-check',
            self::Consumed => 'bi-scissors',
            self::Damaged => 'bi-exclamation-triangle',
            self::Sponsored => 'bi-gift',
            self::OnDisplay => 'bi-easel',
            self::Correction => 'bi-sliders',
            self::Reversal => 'bi-arrow-counterclockwise',
            self::Received => 'bi-truck',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Reserved => '#0dcaf0',
            self::Consumed => '#0d6efd',
            self::Damaged => '#dc3545',
            self::Sponsored => '#fd7e14',
            self::OnDisplay => '#6f42c1',
            self::Correction => '#6c757d',
            self::Reversal => '#198754',
            self::Received => '#20c997',
        };
    }

    /**
     * The `units_*` counter this movement adds to, if any. Reservation,
     * correction and reversal move stock without belonging to a bucket.
     */
    public function bucketColumn(): ?string
    {
        return match ($this) {
            // Reservation deliberately has none. The material is spoken for,
            // not spent, and the report's Consumed column would be a lie until
            // someone actually starts making the thing.
            self::Reserved => null,
            self::Consumed => 'units_consumed',
            self::Damaged => 'units_damaged',
            self::Sponsored => 'units_sponsored',
            self::OnDisplay => 'units_on_display',
            self::Correction, self::Reversal, self::Received => null,
        };
    }

    /**
     * Whether the quantity comes off available stock. Display units are still
     * owned by the shop — they're just standing in a cabinet — so they only
     * get tagged.
     */
    public function reducesStock(): bool
    {
        return match ($this) {
            self::Reserved, self::Consumed, self::Damaged, self::Sponsored => true,
            self::OnDisplay, self::Correction, self::Reversal, self::Received => false,
        };
    }

    /**
     * Reasons a person can pick in the Record Usage form. Correction is
     * admin-only; reversal is never chosen, it comes from the Reverse button
     * on an existing entry; and reservation is only ever written by an order
     * approval.
     *
     * @return array<int, self>
     */
    public static function selectable(bool $includeCorrection = false): array
    {
        $cases = [self::Consumed, self::Damaged, self::Sponsored, self::OnDisplay];

        if ($includeCorrection) {
            $cases[] = self::Correction;
        }

        return $cases;
    }
}
