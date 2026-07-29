<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Enterprise API v1 OpenAPI / Swagger Specification Controller
 */
class DocsController extends Controller
{
    /**
     * Serve OpenAPI 3.0 JSON specification.
     */
    public function index(): JsonResponse
    {
        $spec = [
            'openapi' => '3.0.0',
            'info' => [
                'title' => 'CSE370 Enterprise Blood Bank Modernized API',
                'version' => '1.0.0',
                'description' => 'REST API documentation for the modernized Enterprise Blood Bank Management System (Phase 3).',
            ],
            'servers' => [
                ['url' => '/api/v1', 'description' => 'API Version 1 Endpoint Base'],
            ],
            'paths' => [
                '/auth/register' => [
                    'post' => [
                        'summary' => 'Register a new user',
                        'tags' => ['Authentication'],
                        'requestBody' => [
                            'required' => true,
                            'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/RegisterRequest']]],
                        ],
                        'responses' => [
                            '201' => ['description' => 'User registered successfully'],
                            '422' => ['description' => 'Validation error'],
                        ],
                    ],
                ],
                '/auth/login' => [
                    'post' => [
                        'summary' => 'User authentication login',
                        'tags' => ['Authentication'],
                        'requestBody' => [
                            'required' => true,
                            'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/LoginRequest']]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Login successful'],
                            '401' => ['description' => 'Invalid credentials'],
                        ],
                    ],
                ],
                '/donations' => [
                    'post' => [
                        'summary' => 'Log donor blood bag donation',
                        'tags' => ['Donations'],
                        'security' => [['cookieAuth' => []]],
                        'requestBody' => [
                            'required' => true,
                            'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/DonationRequest']]],
                        ],
                        'responses' => [
                            '201' => ['description' => 'Donation logged successfully'],
                            '422' => ['description' => '90-day rest rule violation or invalid input'],
                        ],
                    ],
                ],
                '/donations/inventory' => [
                    'get' => [
                        'summary' => 'Calculate global blood inventory summary',
                        'tags' => ['Donations'],
                        'responses' => [
                            '200' => ['description' => 'Inventory summary retrieved'],
                        ],
                    ],
                ],
                '/searches' => [
                    'get' => [
                        'summary' => 'List and filter blood search requests',
                        'tags' => ['Search Requests'],
                        'parameters' => [
                            ['name' => 'blood_group', 'in' => 'query', 'schema' => ['type' => 'string']],
                            ['name' => 'search_status', 'in' => 'query', 'schema' => ['type' => 'boolean']],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Search requests retrieved'],
                        ],
                    ],
                    'post' => [
                        'summary' => 'Create a new blood search request',
                        'tags' => ['Search Requests'],
                        'security' => [['cookieAuth' => []]],
                        'requestBody' => [
                            'required' => true,
                            'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/CreateSearchRequest']]],
                        ],
                        'responses' => [
                            '201' => ['description' => 'Search request created successfully'],
                        ],
                    ],
                ],
                '/searches/{id}/resolve' => [
                    'post' => [
                        'summary' => 'Resolve an open blood search request',
                        'tags' => ['Search Requests'],
                        'security' => [['cookieAuth' => []]],
                        'parameters' => [
                            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Search request resolved successfully'],
                            '422' => ['description' => 'Self-resolution or blood group incompatibility error'],
                        ],
                    ],
                ],
                '/hospitals' => [
                    'get' => [
                        'summary' => 'List hospitals with blood stock levels',
                        'tags' => ['Hospital Directory'],
                        'responses' => [
                            '200' => ['description' => 'Hospital directory retrieved'],
                        ],
                    ],
                ],
                '/hospitals/{id}' => [
                    'get' => [
                        'summary' => 'Get hospital details and inventory stock',
                        'tags' => ['Hospital Directory'],
                        'parameters' => [
                            ['name' => 'id', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'integer']],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Hospital details retrieved'],
                            '404' => ['description' => 'Hospital not found'],
                        ],
                    ],
                ],
            ],
            'components' => [
                'securitySchemes' => [
                    'cookieAuth' => [
                        'type' => 'apiKey',
                        'in' => 'cookie',
                        'name' => 'laravel_session',
                    ],
                ],
                'schemas' => [
                    'RegisterRequest' => [
                        'type' => 'object',
                        'required' => ['first_name', 'email', 'password', 'sex', 'date_of_birth', 'blood_group', 'phone'],
                        'properties' => [
                            'first_name' => ['type' => 'string'],
                            'last_name' => ['type' => 'string'],
                            'email' => ['type' => 'string', 'format' => 'email'],
                            'password' => ['type' => 'string'],
                            'sex' => ['type' => 'string', 'enum' => ['Male', 'Female']],
                            'date_of_birth' => ['type' => 'string', 'format' => 'date'],
                            'blood_group' => ['type' => 'string', 'enum' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']],
                            'phone' => ['type' => 'string'],
                        ],
                    ],
                    'LoginRequest' => [
                        'type' => 'object',
                        'required' => ['email', 'password'],
                        'properties' => [
                            'email' => ['type' => 'string', 'format' => 'email'],
                            'password' => ['type' => 'string'],
                        ],
                    ],
                    'DonationRequest' => [
                        'type' => 'object',
                        'required' => ['blood_group', 'date_collected'],
                        'properties' => [
                            'blood_group' => ['type' => 'string', 'enum' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']],
                            'date_collected' => ['type' => 'string', 'format' => 'date'],
                            'quantity' => ['type' => 'number', 'example' => 500.00],
                            'hospital_id' => ['type' => 'integer', 'nullable' => true],
                            'blood_bank_id' => ['type' => 'integer', 'nullable' => true],
                        ],
                    ],
                    'CreateSearchRequest' => [
                        'type' => 'object',
                        'required' => ['content', 'blood_group'],
                        'properties' => [
                            'content' => ['type' => 'string'],
                            'blood_group' => ['type' => 'string', 'enum' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']],
                        ],
                    ],
                ],
            ],
        ];

        return response()->json($spec);
    }
}
