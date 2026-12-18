# Campus Student Marketplace on AWS

A marketplace where university students buy and sell second-hand items (textbooks, electronics, furniture and more). It is written in PHP and MySQL and deployed on AWS with **Compute, Storage, Networking and Database** services.

> **New to AWS?** Open **[START_HERE.html](START_HERE.html)** in your browser for a click-by-click beginner guide.

- **Source code:** https://github.com/danielhafeez/campus-student-marketplace
- **Video presentation:** _YouTube link here_
- **Live demo:** taken down (the group's official deployment is maintained by the project leader)

---

## 1. Architecture

| Area | AWS service | Role in the app |
|---|---|---|
| Compute | **Amazon EC2** (t3.micro, Amazon Linux 2023) | Runs Apache + PHP 8, serves the website |
| Storage | **Amazon S3** | Stores product images; bucket is private, images served via pre-signed URLs |
| Database | **Amazon RDS for MySQL** (db.t4g.micro) | Stores users, products, categories, admins |
| Networking | **Amazon VPC**: public and private subnets, Internet Gateway, route tables, security groups | Isolates the database from the internet |
| Security | **AWS IAM** role | Lets EC2 use S3 without any access keys in the code |

```
                 Internet
                    │
            ┌───────▼────────┐
            │Internet Gateway│
 ┌──────────┴────────────────┴──────────────── VPC 10.0.0.0/16 ─┐
 │  Public subnet                    Private subnets (2 AZs)    │
 │ ┌──────────────────┐   3306    ┌────────────────────────┐    │
 │ │ EC2  web-sg      ├──────────►│ RDS MySQL   db-sg      │    │
 │ │ Apache + PHP     │           │ (no public access)     │    │
 │ └────────┬─────────┘           └────────────────────────┘    │
 └──────────┼────────────────────────────────────────────────────┘
            │ IAM role (PutObject / GetObject / DeleteObject)
            ▼
     ┌──────────────┐
     │  S3 bucket   │  private, encrypted, products/*.jpg
     └──────────────┘
```

**Request flow:** a student opens the site → EC2 runs the PHP page → the page queries RDS over the private network → product images are uploaded to S3 with the IAM role, and the browser loads them through short-lived pre-signed URLs.

## 2. Features
- Student registration and login (passwords hashed with `password_hash()`)
- Post, edit, delete and mark-as-sold listings with an image
- Search and filter by category
- Admin panel for moderating users and listings
- PDO prepared statements (stops SQL injection), output escaping (stops XSS), ownership checks on every edit and delete

## 3. Project structure
```
├── index.php, product.php, ...   Student pages
├── admin/                        Admin panel
├── config/db.php                 DB connection; reads config/config.php
├── config/config.example.php     Copy to config.php and fill in
├── includes/storage.php          S3 / local image storage
├── database.sql                  Schema + seed data
├── composer.json                 AWS SDK for PHP
├── deploy/ec2-user-data.sh       EC2 bootstrap script
├── deploy/s3-access-policy.json  IAM policy for the EC2 role
└── docs/                         Report, diagram, screenshots
```

---

## 4. Step-by-step deployment guide

> **Region:** use one region for everything. This guide uses **US East (N. Virginia) `us-east-1`**.
> **Cost:** about $0.035/hour while everything runs. Follow section 6 to delete everything when you finish.

### Step 0: Protect your credit
1. Go to **Billing and Cost Management → Budgets → Create budget**.
2. Choose **Use a template → Zero spend budget** (or a monthly cost budget of $5) and enter your email.

### Step 1: Push the code to GitHub
EC2 downloads the code from GitHub, so do this first.
```bash
git init
git add .
git commit -m "Campus Student Marketplace"
git branch -M main
git remote add origin https://github.com/<your-username>/campus-student-marketplace.git
git push -u origin main
```
The repository must be **public** so EC2 can clone it without a password.

### Step 2: Create the VPC (Networking)
1. Open **VPC → Create VPC → VPC and more**.
2. Settings:
   - Name tag auto-generation: `campus-marketplace`
   - IPv4 CIDR: `10.0.0.0/16`
   - Number of Availability Zones: **2**
   - Public subnets: **2**, Private subnets: **2**
   - NAT gateways: **None** (a NAT gateway costs about $32/month and is not needed)
   - VPC endpoints: **None**
   - Enable DNS hostnames and DNS resolution: **checked**
3. Click **Create VPC**. The wizard creates the subnets, the Internet Gateway and both route tables.
4. Open **Subnets**, select each **public** subnet, then **Actions → Edit subnet settings → Enable auto-assign public IPv4 address**.

📸 _Screenshot: the VPC resource map_

### Step 3: Create the security groups (Networking)
**VPC → Security groups → Create security group**, both in the `campus-marketplace-vpc`:

| Name | Inbound rule | Source |
|---|---|---|
| `web-sg` | HTTP, port 80 | `0.0.0.0/0` (anyone) |
| `web-sg` | SSH, port 22 | **My IP** |
| `db-sg` | MySQL/Aurora, port 3306 | **`web-sg`** (choose the security group, not an IP) |

The database therefore accepts connections **only from the web server**.

📸 _Screenshot: the db-sg inbound rules_

### Step 4: Create the RDS database (Database)
1. **RDS → Subnet groups → Create DB subnet group**
   - Name `campus-db-subnets`, VPC `campus-marketplace-vpc`, pick both AZs and **both private subnets**.
2. **RDS → Databases → Create database**
   - Creation method: **Standard create**, engine **MySQL**
   - Templates: **Free tier** (or *Sandbox*)
   - DB instance identifier: `campus-db`
   - Master username: `admin`. Choose **Self managed** and type a password. **Write it down.**
   - Instance class: **db.t4g.micro** (or db.t3.micro)
   - Storage: General Purpose SSD, **20 GiB**, **untick** storage autoscaling
   - Deployment: **Single-AZ**
   - Connectivity: VPC `campus-marketplace-vpc`, subnet group `campus-db-subnets`, **Public access: No**, security group **`db-sg`** (remove `default`)
   - Monitoring: leave Performance Insights and Enhanced Monitoring **off**
3. Click **Create database**. It takes about 5–10 minutes.
4. Open `campus-db` and copy the **Endpoint**, e.g. `campus-db.abc123.us-east-1.rds.amazonaws.com`.

📸 _Screenshot: the database summary with "Publicly accessible: No"_

### Step 5: Create the S3 bucket (Storage)
1. **S3 → Create bucket**
   - Bucket type **General purpose**. Name: `campus-marketplace-images-<yourname>` (names are global, so it must be unique)
   - **Block all public access: ON** (leave it ticked)
   - Default encryption: SSE-S3
2. Click **Create bucket**.

The bucket stays private. The app makes **pre-signed URLs** that let a browser view one image for 1 hour, so nobody can list or download the whole bucket.

### Step 6: Create the IAM role for EC2 (Security)
1. **IAM → Roles → Create role**
   - Trusted entity: **AWS service → EC2**
   - Skip the permissions page (click Next), name it `campus-marketplace-ec2-role`, and create it.
2. Open the role, then **Add permissions → Create inline policy → JSON**. Paste [deploy/s3-access-policy.json](deploy/s3-access-policy.json) and **replace the bucket name** with yours.
3. Name the policy `marketplace-s3-images` and save it.

The role follows **least privilege**: it can only put, get and delete objects under `products/` in this one bucket.

> **AWS Academy Learner Lab:** you can't create roles there. Choose the existing **`LabInstanceProfile`** in Step 7 instead.

> **Shortcut with AWS CloudShell:** after Step 2, Steps 3, 4a, 5 and 6 can also be done in one go.
> Open **CloudShell** (the `>_` icon in the console's top bar), upload [deploy/aws-setup.sh](deploy/aws-setup.sh) and run
> `bash aws-setup.sh <your-public-ip> campus-marketplace-images-<yourname>`.
> It creates exactly the same security groups, DB subnet group, bucket and IAM role as the console steps above,
> and everything it makes shows up in the console for screenshots.
> The `web-sg` SSH rule also allows `18.206.107.24/29`, the EC2 Instance Connect range for us-east-1, so **Connect → EC2 Instance Connect** works from the browser.

### Step 7: Launch the EC2 web server (Compute)
1. Open [deploy/ec2-user-data.sh](deploy/ec2-user-data.sh) and fill in the 5 values at the top: GitHub URL, RDS endpoint, DB user and password, and bucket name.
2. **EC2 → Launch instance**
   - Name `campus-web`
   - AMI: **Amazon Linux 2023**
   - Instance type: **t3.micro**
   - Key pair: create one (`campus-key`, .pem) and keep the file safe
   - Network settings → Edit: VPC `campus-marketplace-vpc`, a **public** subnet, Auto-assign public IP **Enable**, security group **`web-sg`**
   - Advanced details → **IAM instance profile: `campus-marketplace-ec2-role`**
   - Advanced details → **User data:** paste the edited script
3. Click **Launch instance**, then wait about **5 minutes** for the script to finish.
4. Copy the instance's **Public IPv4 address** and open `http://<public-ip>` in a browser. Use **http**, not https.

📸 _Screenshot: the instance summary, and the homepage loading_

To watch the setup or debug it: **Connect → EC2 Instance Connect**, then run:
```bash
sudo tail -f /var/log/marketplace-setup.log
```

### Step 8: Test it end to end
1. **Register** a student account and log in.
2. **Post an item** with a photo.
3. In **S3**, open the bucket → `products/`. The image file is there. 📸
4. Prove the data is in RDS (from EC2 Instance Connect):
   ```bash
   mysql -h <RDS-endpoint> -u admin -p -e "SELECT id,title,price,image_path FROM campus_marketplace.products;"
   ```
   📸
5. Right-click the product image → *Copy image address*. The URL is a signed S3 link. Remove everything after `?` and open it: **Access Denied**, which proves the bucket is private. 📸
6. Go to `/admin/login.php` and log in with `admin` / `admin123`. **Change this password straight after.**
7. Try to reach RDS from your own PC (it should fail, because the database is in a private subnet).

---

## 5. Running locally (XAMPP)
1. Copy the folder to `C:\xampp\htdocs\`, then start Apache and MySQL.
2. Import `database.sql` in phpMyAdmin.
3. Copy `config/config.example.php` to `config/config.php`. Leave `s3_bucket` empty, so images go to `uploads/`.
4. Open `http://localhost/campus-student-marketplace/`.

To test S3 locally, run `composer install`, fill in `s3_bucket`, and configure AWS credentials (`aws configure`).

## 6. Clean-up (do this after marking)
Delete the resources in this order so nothing keeps charging:
1. **EC2:** terminate `campus-web` (and release any Elastic IP)
2. **RDS:** delete `campus-db` (untick "create final snapshot"), then delete the subnet group
3. **S3:** empty the bucket, then delete it
4. **VPC:** delete `campus-marketplace-vpc` (this also removes subnets, the IGW, route tables and security groups)
5. **IAM:** delete `campus-marketplace-ec2-role`
6. Check **Billing → Bills** the next day

## 7. Troubleshooting
| Problem | Cause / fix |
|---|---|
| Browser times out | `web-sg` missing port 80, wrong subnet (private), or you typed `https://` |
| "Database connection failed" | Wrong endpoint or password in `config/config.php`, or `db-sg` doesn't allow `web-sg` |
| Image upload fails | IAM role not attached to the instance, or the bucket name in the policy doesn't match |
| Blank page | `sudo tail /var/log/marketplace-setup.log` and `sudo tail /var/log/php-fpm/www-error.log` |

## 8. Possible improvements
- Store the DB password in **AWS Secrets Manager** instead of the config file
- **CloudFront** + HTTPS in front of the site and the images
- **Auto Scaling group + Application Load Balancer** for high availability
- **CloudWatch** alarms on CPU and database connections
