<?php

/**
 * The names, collections and periods of the four-eyes approval.
 *
 * Use case UC-25. Requirements ANF-KERN-423, ANF-KERN-424 (expiry after 48 hours), ANF-KERN-425,
 * ANF-KERN-137 (finished requests and their hints deleted at the latest after 24 hours), ANF-KERN-607
 * (the setting) and ANF-KERN-432 (pages and forms).
 *
 * @license GPL-2.0-or-later
 */
declare (strict_types=1);
namespace TuurioId\Core\Protection\Api;

/**
 * Declares the setting, the store collections, the periods and the form fields of the approval.
 *
 * The values are read through {@see FourEyesApproval}, which implements this interface, for example
 * `FourEyesApproval::COLLECTION`; the interface holds no behaviour.
 */
interface FourEyesNames
{
    /**
     * The setting that switches the four-eyes approval on (ANF-KERN-607; field of the settings).
     */
    public const SETTING = 'four_eyes_approval';
    /**
     * Collection of open requests for a second administrator, one per subject.
     */
    public const COLLECTION = 'four-eyes';
    /**
     * Collection of the confirmation links of earlier versions. Nothing is written there any more; what
     * an earlier version left is removed when the plugin is updated or switched on again
     * ({@see FourEyesApproval::voidAll()}, ANF-KERN-425, ANF-KERN-627).
     */
    public const LINK_COLLECTION = 'four-eyes-link';
    /**
     * Collection of the hints "your request lapsed", one per lapsed request, kept for
     * {@see self::KEEP_SECONDS} (ANF-KERN-424, ANF-KERN-137).
     */
    public const LAPSED_COLLECTION = 'four-eyes-lapsed';
    /**
     * Collection of the note that the approval switched itself off (ANF-KERN-425).
     */
    public const OFF_COLLECTION = 'four-eyes-off';
    /**
     * Key of that note.
     */
    public const OFF_KEY = 'switched-off';
    /**
     * Deadline of a request for a second administrator: 48 hours ("Fristen Block 4b").
     */
    public const REQUEST_SECONDS = 172800;
    /**
     * Time a lapsed request stays in the store for the periodic task to tell the requester; within
     * 24 hours (ANF-KERN-137).
     */
    public const KEEP_SECONDS = 86400;
    /**
     * Purpose of the protection value of a decision.
     */
    public const PURPOSE_DECIDE = 'four_eyes_decide';
    /**
     * Name of the field that carries the decision or the confirmation.
     */
    public const CHOICE_FIELD = 'tuurio-id-four-eyes-choice';
    /**
     * Decision: approve.
     */
    public const CHOICE_APPROVE = 'approve';
    /**
     * Decision: reject.
     */
    public const CHOICE_REJECT = 'reject';
    /**
     * Decision of the requester: withdraw.
     */
    public const CHOICE_WITHDRAW = 'withdraw';
    /**
     * Step of a renewed sign-in that approves a request.
     */
    public const STEP_APPROVE = 'four_eyes_approve';
    /**
     * Validity of a form's protection value: 30 minutes.
     */
    public const FORM_SECONDS = 1800;
    /**
     * Largest form body read, in bytes.
     */
    public const MAX_BODY_BYTES = 4096;
    /**
     * Name of the periodic task.
     */
    public const TASK_NAME = 'four-eyes';
}
