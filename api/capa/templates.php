<?php
require_once __DIR__ . '/../../backend/config.php';
require_once __DIR__ . '/../../backend/middleware/AuthMiddleware.php';

/**
 * CAPA Templates API
 * مدیریت قالب‌های CAPA
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    // Authentication check
    $auth = new Auth();
    $user = $auth->getCurrentUser();
    
    if (!$user) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'احراز هویت مورد نیاز است',
            'error_code' => 'AUTHENTICATION_REQUIRED'
        ]);
        exit();
    }
    
    $method = $_SERVER['REQUEST_METHOD'];
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $pathParts = explode('/', trim($path, '/'));
    
    // Extract template ID if present
    $templateId = null;
    $apiIndex = array_search('templates', $pathParts);
    if ($apiIndex !== false) {
        $templateId = $pathParts[$apiIndex + 1] ?? null;
    }
    
    // Get request body for POST/PUT requests
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    
    // Route requests based on method
    switch ($method) {
        case 'GET':
            handleGetRequest($templateId, $user);
            break;
            
        case 'POST':
            handlePostRequest($input, $user);
            break;
            
        case 'PUT':
            handlePutRequest($templateId, $input, $user);
            break;
            
        case 'DELETE':
            handleDeleteRequest($templateId, $user);
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'متد HTTP پشتیبانی نمی‌شود',
                'error_code' => 'METHOD_NOT_ALLOWED'
            ]);
            break;
    }
    
} catch (Exception $e) {
    error_log("CAPA Templates API Error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطای داخلی سرور',
        'error_code' => 'INTERNAL_SERVER_ERROR',
        'debug' => DEBUG_MODE ? $e->getMessage() : null
    ]);
}

/**
 * Handle GET requests
 */
function handleGetRequest($templateId, $user) {
    if ($templateId) {
        // GET /api/capa/templates/{id}
        $template = Database::find('capa_templates', $templateId);
        
        if ($template) {
            // Decode JSON fields
            $template['template_data'] = json_decode($template['template_data'], true);
            
            echo json_encode([
                'success' => true,
                'data' => $template
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'قالب یافت نشد',
                'error_code' => 'TEMPLATE_NOT_FOUND'
            ]);
        }
    } else {
        // GET /api/capa/templates - List templates
        $filters = [];
        $page = (int)($_GET['page'] ?? 1);
        $perPage = min((int)($_GET['per_page'] ?? 20), 100);
        
        // Apply filters
        if (!empty($_GET['type'])) {
            $filters['type'] = $_GET['type'];
        }
        if (!empty($_GET['is_active'])) {
            $filters['is_active'] = $_GET['is_active'] === 'true';
        }
        
        $result = Database::paginate('capa_templates', $page, $perPage, $filters, 'created_at DESC');
        
        // Decode JSON fields for each template
        foreach ($result['data'] as &$template) {
            $template['template_data'] = json_decode($template['template_data'], true);
        }
        
        echo json_encode([
            'success' => true,
            'data' => $result['data'],
            'pagination' => [
                'page' => $result['page'],
                'per_page' => $result['per_page'],
                'total' => $result['total'],
                'total_pages' => $result['total_pages'],
                'has_next' => $result['has_next'],
                'has_prev' => $result['has_prev']
            ]
        ]);
    }
}

/**
 * Handle POST requests
 */
function handlePostRequest($input, $user) {
    // Check permissions - only admins and inspectors can create templates
    if (!in_array($user['role'], ['admin', 'inspector'])) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'شما مجوز ایجاد قالب را ندارید',
            'error_code' => 'INSUFFICIENT_PERMISSIONS'
        ]);
        return;
    }
    
    // Validate input
    $validation = validateTemplateData($input);
    if (!$validation['valid']) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'داده‌های ورودی نامعتبر',
            'errors' => $validation['errors'],
            'error_code' => 'VALIDATION_FAILED'
        ]);
        return;
    }
    
    try {
        $templateData = [
            'name' => $input['name'],
            'description' => $input['description'] ?? null,
            'type' => $input['type'],
            'template_data' => json_encode($input['template_data']),
            'is_active' => $input['is_active'] ?? true,
            'created_by' => $user['id']
        ];
        
        $template = Database::insert('capa_templates', $templateData);
        
        // Decode JSON for response
        $template['template_data'] = json_decode($template['template_data'], true);
        
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'قالب با موفقیت ایجاد شد',
            'data' => $template
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'خطا در ایجاد قالب: ' . $e->getMessage(),
            'error_code' => 'CREATE_FAILED'
        ]);
    }
}

/**
 * Handle PUT requests
 */
function handlePutRequest($templateId, $input, $user) {
    if (!$templateId) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه قالب مشخص نشده است',
            'error_code' => 'MISSING_TEMPLATE_ID'
        ]);
        return;
    }
    
    // Check if template exists
    $existingTemplate = Database::find('capa_templates', $templateId);
    if (!$existingTemplate) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'قالب یافت نشد',
            'error_code' => 'TEMPLATE_NOT_FOUND'
        ]);
        return;
    }
    
    // Check permissions - only creator, admins, and inspectors can update
    if (!in_array($user['role'], ['admin', 'inspector']) && $existingTemplate['created_by'] !== $user['id']) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'شما مجوز ویرایش این قالب را ندارید',
            'error_code' => 'INSUFFICIENT_PERMISSIONS'
        ]);
        return;
    }
    
    // Validate input
    $validation = validateTemplateData($input, $templateId);
    if (!$validation['valid']) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'داده‌های ورودی نامعتبر',
            'errors' => $validation['errors'],
            'error_code' => 'VALIDATION_FAILED'
        ]);
        return;
    }
    
    try {
        $updateData = [];
        
        if (isset($input['name'])) {
            $updateData['name'] = $input['name'];
        }
        if (isset($input['description'])) {
            $updateData['description'] = $input['description'];
        }
        if (isset($input['type'])) {
            $updateData['type'] = $input['type'];
        }
        if (isset($input['template_data'])) {
            $updateData['template_data'] = json_encode($input['template_data']);
        }
        if (isset($input['is_active'])) {
            $updateData['is_active'] = $input['is_active'];
        }
        
        $updatedTemplate = Database::update('capa_templates', $templateId, $updateData);
        
        // Decode JSON for response
        $updatedTemplate['template_data'] = json_decode($updatedTemplate['template_data'], true);
        
        echo json_encode([
            'success' => true,
            'message' => 'قالب با موفقیت به‌روزرسانی شد',
            'data' => $updatedTemplate
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'خطا در به‌روزرسانی قالب: ' . $e->getMessage(),
            'error_code' => 'UPDATE_FAILED'
        ]);
    }
}

/**
 * Handle DELETE requests
 */
function handleDeleteRequest($templateId, $user) {
    if (!$templateId) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'شناسه قالب مشخص نشده است',
            'error_code' => 'MISSING_TEMPLATE_ID'
        ]);
        return;
    }
    
    // Check if template exists
    $existingTemplate = Database::find('capa_templates', $templateId);
    if (!$existingTemplate) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'قالب یافت نشد',
            'error_code' => 'TEMPLATE_NOT_FOUND'
        ]);
        return;
    }
    
    // Check permissions - only admins can delete templates
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'شما مجوز حذف قالب را ندارید',
            'error_code' => 'INSUFFICIENT_PERMISSIONS'
        ]);
        return;
    }
    
    try {
        // Soft delete - mark as inactive instead of hard delete
        Database::update('capa_templates', $templateId, ['is_active' => false]);
        
        echo json_encode([
            'success' => true,
            'message' => 'قالب با موفقیت غیرفعال شد'
        ]);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'خطا در حذف قالب: ' . $e->getMessage(),
            'error_code' => 'DELETE_FAILED'
        ]);
    }
}

/**
 * Validate template data
 */
function validateTemplateData($data, $excludeId = null) {
    $errors = [];
    
    // Name validation
    if (empty($data['name'])) {
        $errors['name'] = 'نام قالب الزامی است';
    } elseif (strlen($data['name']) < 3) {
        $errors['name'] = 'نام قالب باید حداقل 3 کاراکتر باشد';
    } elseif (strlen($data['name']) > 255) {
        $errors['name'] = 'نام قالب نباید بیش از 255 کاراکتر باشد';
    } else {
        // Check for duplicate names
        $existingTemplates = Database::where('capa_templates', ['name' => $data['name']]);
        if (!empty($existingTemplates)) {
            foreach ($existingTemplates as $template) {
                if ($template['id'] !== $excludeId) {
                    $errors['name'] = 'قالبی با این نام قبلاً وجود دارد';
                    break;
                }
            }
        }
    }
    
    // Type validation
    $validTypes = ['corrective', 'preventive', 'both'];
    if (empty($data['type'])) {
        $errors['type'] = 'نوع قالب الزامی است';
    } elseif (!in_array($data['type'], $validTypes)) {
        $errors['type'] = 'نوع قالب نامعتبر است';
    }
    
    // Template data validation
    if (empty($data['template_data'])) {
        $errors['template_data'] = 'داده‌های قالب الزامی است';
    } elseif (!is_array($data['template_data'])) {
        $errors['template_data'] = 'داده‌های قالب باید آرایه باشد';
    } else {
        // Validate template structure
        $templateValidation = validateTemplateStructure($data['template_data']);
        if (!$templateValidation['valid']) {
            $errors['template_data'] = $templateValidation['errors'];
        }
    }
    
    // Description validation (optional)
    if (isset($data['description']) && strlen($data['description']) > 1000) {
        $errors['description'] = 'توضیحات نباید بیش از 1000 کاراکتر باشد';
    }
    
    return ['valid' => empty($errors), 'errors' => $errors];
}

/**
 * Validate template structure
 */
function validateTemplateStructure($templateData) {
    $errors = [];
    
    // Check if sections exist
    if (!isset($templateData['sections']) || !is_array($templateData['sections'])) {
        $errors[] = 'قالب باید شامل بخش sections باشد';
        return ['valid' => false, 'errors' => $errors];
    }
    
    if (empty($templateData['sections'])) {
        $errors[] = 'قالب باید حداقل یک بخش داشته باشد';
        return ['valid' => false, 'errors' => $errors];
    }
    
    // Validate each section
    foreach ($templateData['sections'] as $index => $section) {
        $sectionErrors = [];
        
        // Check section title
        if (!isset($section['title']) || empty($section['title'])) {
            $sectionErrors[] = "عنوان بخش {$index} الزامی است";
        }
        
        // Check section fields
        if (!isset($section['fields']) || !is_array($section['fields'])) {
            $sectionErrors[] = "بخش {$index} باید شامل فیلدها باشد";
        } elseif (empty($section['fields'])) {
            $sectionErrors[] = "بخش {$index} باید حداقل یک فیلد داشته باشد";
        } else {
            // Validate each field
            foreach ($section['fields'] as $fieldIndex => $field) {
                if (!isset($field['name']) || empty($field['name'])) {
                    $sectionErrors[] = "نام فیلد {$fieldIndex} در بخش {$index} الزامی است";
                }
                
                if (!isset($field['type']) || empty($field['type'])) {
                    $sectionErrors[] = "نوع فیلد {$fieldIndex} در بخش {$index} الزامی است";
                }
                
                if (!isset($field['label']) || empty($field['label'])) {
                    $sectionErrors[] = "برچسب فیلد {$fieldIndex} در بخش {$index} الزامی است";
                }
                
                // Validate field type
                $validFieldTypes = ['text', 'textarea', 'select', 'date', 'number', 'checkbox', 'radio', 'file', 'user_select'];
                if (isset($field['type']) && !in_array($field['type'], $validFieldTypes)) {
                    $sectionErrors[] = "نوع فیلد {$field['type']} در بخش {$index} نامعتبر است";
                }
                
                // Validate select options
                if (isset($field['type']) && in_array($field['type'], ['select', 'radio']) && 
                    (!isset($field['options']) || !is_array($field['options']) || empty($field['options']))) {
                    $sectionErrors[] = "فیلد {$field['name']} در بخش {$index} باید گزینه‌هایی داشته باشد";
                }
            }
        }
        
        if (!empty($sectionErrors)) {
            $errors = array_merge($errors, $sectionErrors);
        }
    }
    
    return ['valid' => empty($errors), 'errors' => $errors];
}

?>
