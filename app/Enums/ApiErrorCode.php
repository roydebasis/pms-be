<?php

namespace App\Enums;

enum ApiErrorCode: string
{
    case ValidationError = 'VALIDATION_ERROR';
    case Unauthenticated = 'UNAUTHENTICATED';
    case Unauthorized = 'UNAUTHORIZED';
    case NotFound = 'NOT_FOUND';
    case RouteNotFound = 'ROUTE_NOT_FOUND';
    case MethodNotAllowed = 'METHOD_NOT_ALLOWED';
    case BadMethodCall = 'BAD_METHOD_CALL';
    case TooManyRequests = 'TOO_MANY_REQUESTS';
    case PlanExpired = 'PLAN_EXPIRED';
    case InsufficientCredit = 'INSUFFICIENT_CREDIT';
    case InvalidCredentials = 'INVALID_CREDENTIALS';
    case ServerError = 'SERVER_ERROR';
    case ResetLinkFailed = 'RESET_LINK_FAILED';
    case InvalidResetToken = 'INVALID_RESET_TOKEN';
    case EmailAlreadyVerified = 'EMAIL_ALREADY_VERIFIED';
    case InvalidVerificationLink = 'INVALID_VERIFICATION_LINK';
    case InvitationInvalid = 'INVITATION_INVALID';
    case EmailNotVerified = 'EMAIL_NOT_VERIFIED';
    case ConsentRequired = 'CONSENT_REQUIRED';
    case AlreadyLinked = 'ALREADY_LINKED';
}
