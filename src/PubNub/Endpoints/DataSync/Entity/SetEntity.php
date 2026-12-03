<?php

namespace PubNub\Endpoints\DataSync\Entity;

use PubNub\Endpoints\DataSync\DataSyncEndpoint;
use PubNub\Endpoints\DataSync\Traits\HasIfMatch;
use PubNub\Endpoints\DataSync\Traits\HasPayloadAndStatus;
use PubNub\Enums\PNHttpMethod;
use PubNub\Enums\PNOperationType;
use PubNub\Exceptions\PubNubValidationException;
use PubNub\Models\Consumer\DataSync\PNDataSyncEntityResult;

/**
 * Replaces a DataSync entity in full, or creates it when it doesn't exist yet.
 *
 * Anything left unset is cleared, so use updateEntity() when only some fields should change.
 * Without ifMatchesETag() a missing entity is created, which needs entityClass(); with it, the
 * request only ever updates. The entity class is immutable, so on an existing entity it has to be
 * left out or match the stored one.
 *
 * Access Manager permissions: get and update with ifMatchesETag(); without it, get and create for
 * an entity that doesn't exist, or get and update for one that does. Grant get, create and update
 * when it isn't known which.
 */
class SetEntity extends DataSyncEndpoint
{
    use HasPayloadAndStatus;
    use HasIfMatch;

    protected const RESOURCE = "entities";
    protected const MEDIA_TYPE = "application/vnd.pubnub.objects.entity+json;version=1";

    protected string $endpointHttpMethod = PNHttpMethod::PUT;
    protected int $endpointOperationType = PNOperationType::PNDataSyncSetEntityOperation;
    protected string $endpointName = "SetEntity";

    protected ?string $entityClass = null;

    protected ?int $entityClassVersion = null;

    protected ?string $entityClassLevel = null;

    /**
     * @return $this
     */
    public function entityId(string $entityId): static
    {
        $this->id = $entityId;
        return $this;
    }

    /**
     * Required when the entity is created; optional when it already exists.
     *
     * @return $this
     */
    public function entityClass(string $entityClass): static
    {
        $this->entityClass = $entityClass;
        return $this;
    }

    /**
     * @return $this
     */
    public function entityClassVersion(int $entityClassVersion): static
    {
        $this->entityClassVersion = $entityClassVersion;
        return $this;
    }

    /**
     * Either "Global" or "SubKey". Only needed when creating, to disambiguate two classes that
     * share a name at different levels; otherwise the server resolves SubKey before Global.
     *
     * @return $this
     */
    public function entityClassLevel(string $entityClassLevel): static
    {
        $this->entityClassLevel = $entityClassLevel;
        return $this;
    }

    /**
     * @throws PubNubValidationException
     */
    protected function validateParams(): void
    {
        $this->validateSubscribeKey();
        $this->validateId("entityId");
        $this->validateClassVersion($this->entityClassVersion, "entityClassVersion");
    }

    /**
     * @return string
     */
    protected function buildData()
    {
        $data = [];

        if ($this->entityClass !== null && $this->entityClass !== '') {
            $data['entityClass'] = $this->entityClass;
        }

        $data['entityClassVersion'] = $this->entityClassVersion;

        if ($this->entityClassLevel !== null && $this->entityClassLevel !== '') {
            $data['entityClassLevel'] = $this->entityClassLevel;
        }

        return $this->envelopeData($this->withPayloadAndStatus($data));
    }

    public function sync(): PNDataSyncEntityResult
    {
        return parent::sync();
    }

    /**
     * @param array<string, mixed> $result
     */
    protected function createResponse($result): PNDataSyncEntityResult
    {
        return PNDataSyncEntityResult::fromPayload($result);
    }
}
