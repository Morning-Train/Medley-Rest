<?php

namespace MorningMedley\Rest\Abstracts;

use MorningMedley\Rest\Contracts\RestController;

abstract class AbstractRestController implements RestController
{
    /** @var string The REST base or resource name */
    protected string $resource;

    /** @var array The REST resource schema */
    protected array $schema;

    protected string $primaryKey = 'id';
    protected string $primaryKeyRegex = '[\d]+';

    protected function getNamespace(): string
    {
        return config('rest.namespace', 'medley/v1');
    }

    /**
     * Register the REST routes for this resource.
     * Must be called on rest_api_init action
     */
    public function registerRoutes(): void
    {
        \register_rest_route(
            $this->getNamespace(),
            '/' . $this->resource,
            [
                [
                    'methods' => \WP_REST_Server::READABLE,
                    'callback' => $this->getItems(...),
                    'permission_callback' => $this->canGetItems(...),
                    'args' => $this->getItemsArgs(),
                ],
                [
                    'methods' => \WP_REST_Server::CREATABLE,
                    'callback' => $this->createItem(...),
                    'permission_callback' => $this->canCreateItem(...),
                    'args' => $this->createItemArgs(),
                ],
                'schema' => $this->getPublicItemSchema(...),
            ],
        );

        \register_rest_route(
            $this->getNamespace(),
            '/' . $this->resource . "/(?P<{$this->primaryKey}>{$this->primaryKeyRegex})",
            [
                [
                    'methods' => \WP_REST_Server::READABLE,
                    'callback' => $this->getItem(...),
                    'permission_callback' => $this->canGetItem(...),
                    'args' => $this->getItemArgs(),
                ],
                [
                    'methods' => \WP_REST_Server::EDITABLE,
                    'callback' => $this->updateItem(...),
                    'permission_callback' => $this->canUpdateItem(...),
                    'args' => $this->updateItemArgs(),
                ],
                [
                    'methods' => \WP_REST_Server::DELETABLE,
                    'callback' => $this->deleteItem(...),
                    'permission_callback' => $this->canDeleteItem(...),
                    'args' => $this->deleteItemArgs(),
                ],
                'schema' => $this->getPublicItemSchema(...),
            ]
        );
    }

    /**
     * Method for getting the default list of items.
     * GET /$namespace/$resource
     */
    abstract public function getItems(\WP_REST_Request $request): \WP_REST_Response|\WP_Error;

    /**
     * Method for retrieving a single item
     * GET /$namespace/$resource/<id>
     */
    abstract public function getItem(\WP_REST_Request $request): \WP_REST_Response|\WP_Error;

    /**
     * Method for creating an item
     * Should return the new item as response data
     * POST /$namespace/$resource/
     */
    abstract public function createItem(\WP_REST_Request $request): \WP_REST_Response|\WP_Error;

    /**
     * Method for updating an existing item
     * Should return the updated item as response data
     * POST /$namespace/$resource/<id>
     */
    abstract public function updateItem(\WP_REST_Request $request): \WP_REST_Response|\WP_Error;

    /**
     * Method for deleting an item.
     * Should return the deleted item as response data
     * DELETE /$namespace/$resource/<id>
     */
    abstract public function deleteItem(\WP_REST_Request $request): \WP_REST_Response|\WP_Error;

    /**
     * Default permission callback
     */
    public function permissionCheck(\WP_REST_Request $request): bool
    {
        return false;
    }

    /**
     * Permission callback for getItems()
     */
    public function canGetItems(\WP_REST_Request $request): bool
    {
        return $this->permissionCheck($request);
    }

    /**
     * Permission callback for createItem()
     */
    public function canCreateItem(\WP_REST_Request $request): bool
    {
        return $this->permissionCheck($request);
    }

    /**
     * Permission callback for getItem()
     */
    public function canGetItem(\WP_REST_Request $request): bool
    {
        return $this->permissionCheck($request);
    }

    /**
     * Permission callback for updateItem()
     */
    public function canUpdateItem(\WP_REST_Request $request): bool
    {
        return $this->permissionCheck($request);
    }

    /**
     * Permission callback for deleteItem()
     */
    public function canDeleteItem(\WP_REST_Request $request): bool
    {
        return $this->permissionCheck($request);
    }

    /**
     * The properties of the schema
     *
     * @see https://developer.wordpress.org/rest-api/extending-the-rest-api/schema/
     */
    protected function getSchemaProperties(): array
    {
        return [];
    }

    /**
     * The entire item schema
     *
     * @see https://developer.wordpress.org/rest-api/extending-the-rest-api/schema/
     */
    protected function getSchema(): array
    {
        if (isset($this->schema)) {
            return $this->schema;
        }

        $this->schema = [
            '$schema' => 'http://json-schema.org/draft-04/schema#',
            'title' => $this->resource,
            'type' => 'object',
            'properties' => $this->getSchemaProperties(),
        ];

        return $this->schema;
    }

    /**
     * The public variation of the schema.
     * Here 'arg_properties' have been removed
     */
    public function getPublicItemSchema(): array
    {
        $schema = $this->getSchema();

        if (! empty($schema['properties'])) {
            foreach ($schema['properties'] as &$property) {
                unset($property['arg_options']);
            }
        }

        return $schema;
    }

    /**
     * The Arguments for the collection endpoint
     * You may extend this in your controller
     *
     * @see https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/#arguments
     *
     * @return array[]
     */
    protected function getItemsArgs(): array
    {
        return [
            'page' => [
                'description' => __('Current page of the collection.'),
                'type' => 'integer',
                'default' => 1,
                'sanitize_callback' => 'absint',
                'validate_callback' => 'rest_validate_request_arg',
                'minimum' => 1,
            ],
            'per_page' => [
                'description' => __('Maximum number of items to be returned in result set.'),
                'type' => 'integer',
                'minimum' => 1,
                'default' => 10,
                'sanitize_callback' => 'absint',
                'validate_callback' => 'rest_validate_request_arg',
            ],
            'search' => [
                'description' => __('Limit results to those matching a string.'),
                'type' => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'validate_callback' => 'rest_validate_request_arg',
            ],
        ];
    }

    /**
     * The Arguments for the create endpoint
     * Per default this is automatically generated from schema
     *
     * @see https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/#arguments
     *
     * @return array[]
     */
    protected function createItemArgs(): array
    {
        return \rest_get_endpoint_args_for_schema($this->getSchema(), \WP_REST_Server::CREATABLE);
    }

    /**
     * The Arguments for the single item endpoint
     * Per default only id is required as part of the URL
     *
     * @see https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/#arguments
     *
     * @return array[]
     */
    protected function getItemArgs(): array
    {
        return [];
    }

    /**
     * The Arguments for the update endpoint
     * Per default this is automatically generated from schema
     *
     * @see https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/#arguments
     *
     * @return array[]
     */
    protected function updateItemArgs(): array
    {
        return \rest_get_endpoint_args_for_schema($this->getSchema(), \WP_REST_Server::EDITABLE);
    }

    /**
     * The Arguments for the delete endpoint
     * Per default only id is required as part of the URL
     *
     * @see https://developer.wordpress.org/rest-api/extending-the-rest-api/adding-custom-endpoints/#arguments
     *
     * @return array[]
     */
    protected function deleteItemArgs(): array
    {
        return [];
    }
}

