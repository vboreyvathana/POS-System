<?php

namespace App\Enums;

/**
 * Status of a business registration request (Detailed Requirements 2.2).
 */
enum RegistrationStatus: string
{
    case Pending = 'pending';                                          // waiting for ROOT review
    case AdditionalInformationRequired = 'additional_information_required'; // ROOT asked for more documents
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';                                      // withdrawn by the applicant

    /** Still waiting for a final decision. */
    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::AdditionalInformationRequired;
    }
}
