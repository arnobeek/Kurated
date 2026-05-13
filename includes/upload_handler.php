<?php
require_once 'config/config.php';

class UploadHandler
{
    private $uploadPath;
    private $allowedTypes;
    private $maxFileSize;

    public function __construct()
    {
        $this->uploadPath = UPLOAD_PATH;
        $this->allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $this->maxFileSize = 5 * 1024 * 1024; // 5MB

        // Ensure upload directory exists
        if (!is_dir($this->uploadPath)) {
            mkdir($this->uploadPath, 0755, true);
        }
    }

    /**
     * Handle multiple file uploads
     */
    public function handleMultipleUploads($files, $prefix = '')
    {
        $uploadedFiles = [];
        $errors = [];

        if (!isset($files['name']) || !is_array($files['name'])) {
            return ['files' => [], 'errors' => ['No files uploaded']];
        }

        $fileCount = count($files['name']);

        for ($i = 0; $i < $fileCount; $i++) {
            if ($files['error'][$i] === UPLOAD_ERR_OK) {
                $result = $this->handleSingleUpload([
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i],
                    'tmp_name' => $files['tmp_name'][$i],
                    'error' => $files['error'][$i],
                    'size' => $files['size'][$i]
                ], $prefix);

                if ($result['success']) {
                    $uploadedFiles[] = $result['filename'];
                } else {
                    $errors[] = $result['error'];
                }
            }
        }

        return ['files' => $uploadedFiles, 'errors' => $errors];
    }

    /**
     * Handle single file upload
     */
    public function handleSingleUpload($file, $prefix = '')
    {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => $this->getUploadErrorMessage($file['error'])];
        }

        // Validate file size
        if ($file['size'] > $this->maxFileSize) {
            return ['success' => false, 'error' => 'File size exceeds 5MB limit'];
        }

        // Validate file type
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($fileExtension, $this->allowedTypes)) {
            return ['success' => false, 'error' => 'Invalid file type. Only JPG, PNG, GIF, and WebP are allowed'];
        }

        // Generate unique filename
        $filename = $this->generateUniqueFilename($file['name'], $prefix);
        $filepath = $this->uploadPath . $filename;

        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return ['success' => true, 'filename' => $filename, 'filepath' => $filepath];
        } else {
            return ['success' => false, 'error' => 'Failed to move uploaded file'];
        }
    }

    /**
     * Generate unique filename
     */
    private function generateUniqueFilename($originalName, $prefix = '')
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $timestamp = time();
        $random = mt_rand(1000, 9999);
        $prefix = $prefix ? $prefix . '_' : '';

        return $prefix . $timestamp . '_' . $random . '.' . $extension;
    }

    /**
     * Get upload error message
     */
    private function getUploadErrorMessage($errorCode)
    {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'File size too large';
            case UPLOAD_ERR_PARTIAL:
                return 'File upload was incomplete';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'File upload stopped by extension';
            default:
                return 'Unknown upload error';
        }
    }

    /**
     * Delete file from uploads directory
     */
    public function deleteFile($filename)
    {
        $filepath = $this->uploadPath . $filename;
        if (file_exists($filepath)) {
            return unlink($filepath);
        }
        return false;
    }

    /**
     * Get file URL
     */
    public function getFileUrl($filename)
    {
        return SITE_URL . '/uploads/' . $filename;
    }

    /**
     * Validate and sanitize file
     */
    public function validateFile($file)
    {
        // Check if file is actually an image
        $imageInfo = getimagesize($file['tmp_name']);
        if ($imageInfo === false) {
            return false;
        }

        // Check MIME type
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($imageInfo['mime'], $allowedMimes)) {
            return false;
        }

        return true;
    }
}
?>
