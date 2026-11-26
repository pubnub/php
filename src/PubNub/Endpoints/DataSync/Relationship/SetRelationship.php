<?php

namespace PubNub\Endpoints\DataSync\Relationship;

use PubNub\Endpoints\DataSync\DataSyncEndpoint;
use PubNub\Endpoints\DataSync\Traits\HasIfMatch;
use PubNub\Endpoints\DataSync\Traits\HasPayloadAndStatus;
use PubNub\Enums\PNHttpMethod;
use PubNub\Enums\PNOperationType;
use PubNub\Exceptions\PubNubValidationException;
use PubNub\Models\Consumer\DataSync\PNDataSyncRelationshipResult;

/**
 * Replaces a DataSync relationship in full, or creates it when it doesn't exist yet.
 *
 * Without ifMatchesETag() a missing relationship is created, which needs entityAId(), entityBId()
 * and relationshipClass(); with it, the request only ever updates. The relationship class and the
 * two linked entities are immutable, so on an existing relationship they have to be left out or
 * match the stored ones.
 *
 * Access Manager permissions: get and update with ifMatchesETag(); without it, get and create for
 * a relationship that doesn't exist, or get and update for one that does. Grant get, create and
 * update when it isn't known which.
 */
class SetRelationship extends DataSyncEndpoint
{
    use HasPayloadAndStatus;
    use HasIfMatch;

    protected const RESOURCE = "relationships";
    protected const MEDIA_TYPE = "application/vnd.pubnub.objects.relationship+json;version=1";

    protected string $endpointHttpMethod = PNHttpMethod::PUT;
    protected int $endpointOperationType = PNOperationType::PNDataSyncSetRelationshipOperation;
    protected string $endpointName = "SetRelationship";

    protected ?string $entityAId = null;

    protected ?string $entityBId = null;

    protected ?string $relationshipClass = null;

    protected ?int $relationshipClassVersion = null;

    /**
     * @return $this
     */
    public function relationshipId(string $relationshipId): static
    {
        $this->id = $relationshipId;
        return $this;
    }

    /**
     * Identifier of the entity on the source side of the relationship. Required when the
     * relationship is created; optional when it already exists.
     *
     * @return $this
     */
    public function entityAId(string $entityAId): static
    {
        $this->entityAId = $entityAId;
        return $this;
    }

    /**
     * Identifier of the entity on the target side of the relationship. Required when the
     * relationship is created; optional when it already exists.
     *
     * @return $this
     */
    public function entityBId(string $entityBId): static
    {
        $this->entityBId = $entityBId;
        return $this;
    }

    /**
     * Required when the relationship is created; optional when it already exists.
     *
     * @return $this
     */
    public function relationshipClass(string $relationshipClass): static
    {
        $this->relationshipClass = $relationshipClass;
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
        $this->validateId("relationshipId");
        $this->validateClassVersion($this->relationshipClassVersion, "relationshipClassVersion");
    }

    /**
     * @return string
     */
    protected function buildData()
    {
        $data = [];

        if ($this->entityAId !== null && $this->entityAId !== '') {
            $data['entityAId'] = $this->entityAId;
        }

        if ($this->entityBId !== null && $this->entityBId !== '') {
            $data['entityBId'] = $this->entityBId;
        }

        if ($this->relationshipClass !== null && $this->relationshipClass !== '') {
            $data['relationshipClass'] = $this->relationshipClass;
        }

        $data['relationshipClassVersion'] = $this->relationshipClassVersion;

        return $this->envelopeData($this->withPayloadAndStatus($data));
    }

    public function sync(): PNDataSyncRelationshipResult
    {
        return parent::sync();
    }

    /**
     * @param array<string, mixed> $result
     */
    protected function createResponse($result): PNDataSyncRelationshipResult
    {
        return PNDataSyncRelationshipResult::fromPayload($result);
    }
}
