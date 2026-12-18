<?php
// includes/storage.php
// Image storage: Amazon S3 when S3_BUCKET is configured, local uploads/ folder otherwise.
//
// On EC2 the AWS SDK picks up credentials from the instance's IAM role automatically,
// so no access keys are ever stored in the code or config.

const ALLOWED_IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
const MAX_IMAGE_BYTES = 5000000; // 5 MB

function useS3() {
    return !empty(APP_CONFIG['s3_bucket']);
}

function s3Client() {
    static $client = null;
    if ($client === null) {
        require_once __DIR__ . '/../vendor/autoload.php';
        $client = new Aws\S3\S3Client([
            'version' => 'latest',
            'region'  => APP_CONFIG['aws_region'],
        ]);
    }
    return $client;
}

/**
 * Validate and store an uploaded image.
 * Returns ['path' => string] on success or ['error' => string] on failure.
 * The returned path is stored in products.image_path:
 *   S3:    "products/prod_xxx.jpg" (object key)
 *   local: "uploads/prod_xxx.jpg"
 */
function storeUploadedImage(array $file) {
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_TYPES, true)) {
        return ['error' => 'Only JPG, PNG, GIF and WEBP images are allowed.'];
    }
    if ($file['size'] > MAX_IMAGE_BYTES) {
        return ['error' => 'Image size exceeds 5MB limit.'];
    }
    if (@getimagesize($file['tmp_name']) === false) {
        return ['error' => 'The uploaded file is not a valid image.'];
    }

    $filename = uniqid('prod_', true) . '.' . $ext;

    if (useS3()) {
        $key = 'products/' . $filename;
        try {
            s3Client()->putObject([
                'Bucket'      => APP_CONFIG['s3_bucket'],
                'Key'         => $key,
                'SourceFile'  => $file['tmp_name'],
                'ContentType' => mime_content_type($file['tmp_name']) ?: 'application/octet-stream',
            ]);
        } catch (Exception $e) {
            error_log('S3 upload failed: ' . $e->getMessage());
            return ['error' => 'Failed to upload image to storage.'];
        }
        return ['path' => $key];
    }

    $dir = __DIR__ . '/../uploads/';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        return ['error' => 'Failed to upload image.'];
    }
    return ['path' => 'uploads/' . $filename];
}

/** Delete a stored image (S3 object or local file). Never throws. */
function deleteStoredImage($path) {
    if (empty($path)) {
        return;
    }
    if (useS3()) {
        try {
            s3Client()->deleteObject(['Bucket' => APP_CONFIG['s3_bucket'], 'Key' => $path]);
        } catch (Exception $e) {
            error_log('S3 delete failed: ' . $e->getMessage());
        }
        return;
    }
    $file = __DIR__ . '/../' . $path;
    if (is_file($file)) {
        unlink($file);
    }
}

/**
 * URL for showing an image in <img src>.
 * S3: a pre-signed URL valid for 1 hour, so the bucket can stay fully private.
 * $prefix is the relative path to the site root (e.g. '../' from /admin).
 */
function imageUrl($path, $placeholder, $prefix = '') {
    if (empty($path)) {
        return $placeholder;
    }
    if (useS3()) {
        try {
            $cmd = s3Client()->getCommand('GetObject', [
                'Bucket' => APP_CONFIG['s3_bucket'],
                'Key'    => $path,
            ]);
            return (string) s3Client()->createPresignedRequest($cmd, '+60 minutes')->getUri();
        } catch (Exception $e) {
            error_log('S3 presign failed: ' . $e->getMessage());
            return $placeholder;
        }
    }
    return is_file(__DIR__ . '/../' . $path) ? $prefix . $path : $placeholder;
}
