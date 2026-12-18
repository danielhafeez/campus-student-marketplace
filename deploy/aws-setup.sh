#!/bin/bash
# Creates the security groups, RDS subnet group, S3 bucket and IAM role
# (guide steps 3, 4a, 5 and 6) from AWS CloudShell, after the VPC exists.
# Run in us-east-1:  bash aws-setup.sh <your-ip> <bucket-name>
MYIP=$1
BUCKET=$2
R=us-east-1
VPC=$(aws ec2 describe-vpcs --region $R --filters Name=tag:Name,Values=campus-marketplace-vpc --query 'Vpcs[0].VpcId' --output text)
echo "VPC: $VPC"

# Step 3: security groups (web-sg open on 80; db-sg only accepts web-sg on 3306)
WEB=$(aws ec2 create-security-group --region $R --vpc-id $VPC --group-name web-sg --description "Web server HTTP and SSH" --tag-specifications 'ResourceType=security-group,Tags=[{Key=Name,Value=web-sg}]' --query GroupId --output text)
aws ec2 authorize-security-group-ingress --region $R --group-id $WEB --ip-permissions \
  "IpProtocol=tcp,FromPort=80,ToPort=80,IpRanges=[{CidrIp=0.0.0.0/0,Description=HTTP-anyone}]" \
  "IpProtocol=tcp,FromPort=22,ToPort=22,IpRanges=[{CidrIp=$MYIP/32,Description=SSH-my-IP},{CidrIp=18.206.107.24/29,Description=EC2-Instance-Connect}]" > /dev/null
DB=$(aws ec2 create-security-group --region $R --vpc-id $VPC --group-name db-sg --description "RDS MySQL only from web-sg" --tag-specifications 'ResourceType=security-group,Tags=[{Key=Name,Value=db-sg}]' --query GroupId --output text)
aws ec2 authorize-security-group-ingress --region $R --group-id $DB --ip-permissions \
  "IpProtocol=tcp,FromPort=3306,ToPort=3306,UserIdGroupPairs=[{GroupId=$WEB,Description=MySQL-from-web-sg}]" > /dev/null
echo "web-sg: $WEB  db-sg: $DB"

# Step 4a: DB subnet group with the two private subnets
PRIV=$(aws ec2 describe-subnets --region $R --filters Name=vpc-id,Values=$VPC "Name=tag:Name,Values=*private*" --query 'Subnets[].SubnetId' --output text)
aws rds create-db-subnet-group --region $R --db-subnet-group-name campus-db-subnets --db-subnet-group-description "Private subnets for campus-db" --subnet-ids $PRIV --query 'DBSubnetGroup.DBSubnetGroupName' --output text

# Step 5: private, encrypted S3 bucket (Block Public Access and SSE-S3 are on by default)
aws s3api create-bucket --region $R --bucket $BUCKET --output text
aws s3api put-public-access-block --bucket $BUCKET --public-access-block-configuration BlockPublicAcls=true,IgnorePublicAcls=true,BlockPublicPolicy=true,RestrictPublicBuckets=true

# Step 6: IAM role for EC2 with least-privilege S3 access, plus its instance profile
aws iam create-role --role-name campus-marketplace-ec2-role --description "EC2 web server access to the image bucket" --assume-role-policy-document '{"Version":"2012-10-17","Statement":[{"Effect":"Allow","Principal":{"Service":"ec2.amazonaws.com"},"Action":"sts:AssumeRole"}]}' --query Role.Arn --output text
aws iam put-role-policy --role-name campus-marketplace-ec2-role --policy-name marketplace-s3-images --policy-document "{\"Version\":\"2012-10-17\",\"Statement\":[{\"Sid\":\"MarketplaceImages\",\"Effect\":\"Allow\",\"Action\":[\"s3:PutObject\",\"s3:GetObject\",\"s3:DeleteObject\"],\"Resource\":\"arn:aws:s3:::$BUCKET/products/*\"}]}"
aws iam create-instance-profile --instance-profile-name campus-marketplace-ec2-role --query InstanceProfile.Arn --output text
aws iam add-role-to-instance-profile --instance-profile-name campus-marketplace-ec2-role --role-name campus-marketplace-ec2-role
echo "=== Done: bucket $BUCKET, role campus-marketplace-ec2-role ==="
