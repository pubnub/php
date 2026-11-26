<?php

namespace PubNub\Endpoints\DataSync\Membership;

use PubNub\Endpoints\DataSync\DataSyncEndpoint;
use PubNub\Endpoints\DataSync\Traits\HasIfMatch;
use PubNub\Endpoints\DataSync\Traits\HasPayloadAndStatus;
use PubNub\Enums\PNHttpMethod;
use PubNub\Enums\PNOperationType;
use PubNub\Exceptions\PubNubValidationException;
use PubNub\Models\Consumer\DataSync\PNDataSyncMembershipResult;

/**
 * Replaces a DataSync membership in full, or creates it when it doesn't exist yet.
 *
 * Without ifMatchesETag() a missing membership is created, which needs channelId() and userId();
 * with it, the request only ever updates. The linked channel and user are immutable, so on an
 * existing membership they have to be left out or match the stored ones.
 *
 * Access Manager permissions: get and update with ifMatchesETag(); without it, get and create for
 * a membership that doesn't exist, or get and update for one that does. Grant get, create and
 * update when it isn't known which.
 */
class SetMembership extends DataSyncEndpoint
{
    use HasPayloadAndStatus;
    use HasIfMatch;

    protected const RESOURCE = "memberships";
    protected const MEDIA_TYPE = "application/vnd.pubnub.objects.membership+json;version=1";

    protected string $endpointHttpMethod = PNHttpMethod::PUT;
    protected int $endpointOperationType = PNOperationType::PNDataSyncSetMembershipOperation;
    protected string $endpointName = "SetMembership";

    protected ?string $channelId = null;

    protected ?string $userId = null;

    protected ?int $relationshipClassVersion = null;

    /**
     * @return $this
     */
    public function membershipId(string $membershipId): static
    {
        $this->id = $membershipId;
        return $this;
    }

    /**
     * Required when the membership is created; optional when it already exists.
     *
     * @return $this
     */
    public function channelId(string $channelId): static
    {
        $this->channelId = $channelId;
        return $this;
    }

    /**
     * Required when the membership is created; optional when it already exists.
     *
     * @return $this
     */
    public function userId(string $userId): static
    {
        $this->userId = $userId;
        return $this;
    }

    /**
     * @return $this
     */
    public function relationshipClassVersion(int $relationshipClassVersion): static
    {
        $this->relationshipClassVersion = $relationshipClassVersion;
        return $this;
    }

    /**
     * @throws PubNubValidationException
     */
    protected function validateParams(): void
    {
        $this->validateSubscribeKey();
        $this->validateId("membershipId");
        $this->validateClassVersion($this->relationshipClassVersion, "relationshipClassVersion");
    }

    /**
     * @return string
     */
    protected function buildData()
    {
        $data = [];

        if ($this->channelId !== null && $this->channelId !== '') {
            $data['channelId'] = $this->channelId;
        }

        if ($this->userId !== null && $this->userId !== '') {
            $data['userId'] = $this->userId;
        }

        $data['relationshipClassVersion'] = $this->relationshipClassVersion;

        return $this->envelopeData($this->withPayloadAndStatus($data));
    }

    public function sync(): PNDataSyncMembershipResult
    {
        return parent::sync();
    }

    /**
     * @param array<string, mixed> $result
     */
    protected function createResponse($result): PNDataSyncMembershipResult
    {
        return PNDataSyncMembershipResult::fromPayload($result);
    }
}
