
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `idms_dormitory` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `idms_dormitory`;
DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin` (
  `admin_id` varchar(10) NOT NULL,
  `admin_username` varchar(50) NOT NULL,
  `admin_password` varchar(255) NOT NULL,
  `admin_fname` varchar(50) DEFAULT NULL,
  `admin_lname` varchar(50) DEFAULT NULL,
  `admin_phone` varchar(10) DEFAULT NULL,
  `admin_email` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `uq_admin_username` (`admin_username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES ('ADM01','admin','$2y$10$8LlF5/qlLWlvC4zxX/qSh.tG6BH4l22VwCXl.nGECdVhvKojI9RAC','วรวุฒิ','ผู้ดูแล','0812345678','admin@chatsirikan.test');
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `bill`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bill` (
  `bill_id` varchar(10) NOT NULL,
  `bill_month` char(7) NOT NULL COMMENT 'รอบบิล YYYY-MM',
  `bill_date` date NOT NULL,
  `due_date` date NOT NULL,
  `room_rent` decimal(10,2) NOT NULL DEFAULT 0.00,
  `electric_units` decimal(10,2) NOT NULL DEFAULT 0.00,
  `electric_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `water_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `penalty_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `net_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `bill_status` varchar(20) NOT NULL DEFAULT 'pending' COMMENT 'pending | paid',
  `paid_date` date DEFAULT NULL,
  `record_id` varchar(10) NOT NULL,
  `room_id` varchar(10) NOT NULL,
  `contract_id` varchar(10) NOT NULL,
  PRIMARY KEY (`bill_id`),
  UNIQUE KEY `uq_bill_room_month` (`room_id`,`bill_month`),
  KEY `idx_bill_record` (`record_id`),
  KEY `idx_bill_contract` (`contract_id`),
  CONSTRAINT `fk_bill_contract` FOREIGN KEY (`contract_id`) REFERENCES `contract` (`contract_id`),
  CONSTRAINT `fk_bill_record` FOREIGN KEY (`record_id`) REFERENCES `utility_record` (`record_id`),
  CONSTRAINT `fk_bill_room` FOREIGN KEY (`room_id`) REFERENCES `room` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `bill` WRITE;
/*!40000 ALTER TABLE `bill` DISABLE KEYS */;
INSERT INTO `bill` VALUES ('BIL001','2026-07','2026-08-01','2026-08-10',3500.00,148.00,1184.00,150.00,0.00,4834.00,'paid','2026-08-08','REC001','A01','CNT001'),('BIL002','2026-08','2026-09-01','2026-09-10',3500.00,254.00,2032.00,150.00,0.00,5682.00,'paid','2026-09-07','REC002','A01','CNT001'),('BIL003','2026-09','2026-10-01','2026-10-10',3500.00,162.00,1296.00,150.00,0.00,4946.00,'paid','2026-10-08','REC003','A01','CNT001'),('BIL004','2026-10','2026-11-01','2026-11-10',3500.00,196.00,1568.00,150.00,0.00,5218.00,'paid','2026-11-04','REC004','A01','CNT001'),('BIL005','2026-11','2026-12-01','2026-12-10',3500.00,186.00,1488.00,150.00,400.00,5538.00,'pending',NULL,'REC005','A01','CNT001'),('BIL006','2026-07','2026-08-01','2026-08-10',3500.00,144.00,1152.00,150.00,0.00,4802.00,'paid','2026-08-05','REC006','A02','CNT002'),('BIL007','2026-08','2026-09-01','2026-09-10',3500.00,241.00,1928.00,150.00,0.00,5578.00,'paid','2026-09-08','REC007','A02','CNT002'),('BIL008','2026-09','2026-10-01','2026-10-10',3500.00,250.00,2000.00,150.00,0.00,5650.00,'paid','2026-10-03','REC008','A02','CNT002'),('BIL009','2026-10','2026-11-01','2026-11-10',3500.00,236.00,1888.00,150.00,0.00,5538.00,'paid','2026-11-06','REC009','A02','CNT002'),('BIL010','2026-11','2026-12-01','2026-12-10',3500.00,178.00,1424.00,150.00,100.00,5174.00,'paid','2026-12-12','REC010','A02','CNT002'),('BIL011','2026-07','2026-08-01','2026-08-10',3500.00,184.00,1472.00,150.00,0.00,5122.00,'paid','2026-08-06','REC011','A03','CNT003'),('BIL012','2026-08','2026-09-01','2026-09-10',3500.00,176.00,1408.00,150.00,0.00,5058.00,'paid','2026-09-07','REC012','A03','CNT003'),('BIL013','2026-09','2026-10-01','2026-10-10',3500.00,225.00,1800.00,150.00,0.00,5450.00,'paid','2026-10-04','REC013','A03','CNT003'),('BIL014','2026-10','2026-11-01','2026-11-10',3500.00,234.00,1872.00,150.00,0.00,5522.00,'paid','2026-11-08','REC014','A03','CNT003'),('BIL015','2026-11','2026-12-01','2026-12-10',3500.00,216.00,1728.00,150.00,0.00,5378.00,'paid','2026-12-05','REC015','A03','CNT003'),('BIL016','2026-07','2026-08-01','2026-08-10',3500.00,210.00,1680.00,150.00,0.00,5330.00,'paid','2026-08-08','REC016','A05','CNT004'),('BIL017','2026-08','2026-09-01','2026-09-10',3500.00,156.00,1248.00,150.00,0.00,4898.00,'paid','2026-09-04','REC017','A05','CNT004'),('BIL018','2026-09','2026-10-01','2026-10-10',3500.00,193.00,1544.00,150.00,0.00,5194.00,'paid','2026-10-08','REC018','A05','CNT004'),('BIL019','2026-10','2026-11-01','2026-11-10',3500.00,168.00,1344.00,150.00,0.00,4994.00,'paid','2026-11-09','REC019','A05','CNT004'),('BIL020','2026-11','2026-12-01','2026-12-10',3500.00,224.00,1792.00,150.00,0.00,5442.00,'pending',NULL,'REC020','A05','CNT004'),('BIL021','2026-07','2026-08-01','2026-08-10',3200.00,254.00,2032.00,150.00,0.00,5382.00,'paid','2026-08-05','REC021','B01','CNT005'),('BIL022','2026-08','2026-09-01','2026-09-10',3200.00,228.00,1824.00,150.00,0.00,5174.00,'paid','2026-09-06','REC022','B01','CNT005'),('BIL023','2026-09','2026-10-01','2026-10-10',3200.00,238.00,1904.00,150.00,0.00,5254.00,'paid','2026-10-04','REC023','B01','CNT005'),('BIL024','2026-10','2026-11-01','2026-11-10',3200.00,222.00,1776.00,150.00,0.00,5126.00,'paid','2026-11-07','REC024','B01','CNT005'),('BIL025','2026-11','2026-12-01','2026-12-10',3200.00,166.00,1328.00,150.00,0.00,4678.00,'paid','2026-12-07','REC025','B01','CNT005'),('BIL026','2026-07','2026-08-01','2026-08-10',3200.00,252.00,2016.00,150.00,0.00,5366.00,'paid','2026-08-07','REC026','B02','CNT006'),('BIL027','2026-08','2026-09-01','2026-09-10',3200.00,208.00,1664.00,150.00,0.00,5014.00,'paid','2026-09-08','REC027','B02','CNT006'),('BIL028','2026-09','2026-10-01','2026-10-10',3200.00,213.00,1704.00,150.00,0.00,5054.00,'paid','2026-10-04','REC028','B02','CNT006'),('BIL029','2026-10','2026-11-01','2026-11-10',3200.00,260.00,2080.00,150.00,0.00,5430.00,'paid','2026-11-05','REC029','B02','CNT006'),('BIL030','2026-11','2026-12-01','2026-12-10',3200.00,246.00,1968.00,150.00,400.00,5718.00,'pending',NULL,'REC030','B02','CNT006'),('BIL031','2026-07','2026-08-01','2026-08-10',3200.00,254.00,2032.00,150.00,0.00,5382.00,'paid','2026-08-07','REC031','B04','CNT007'),('BIL032','2026-08','2026-09-01','2026-09-10',3200.00,246.00,1968.00,150.00,0.00,5318.00,'paid','2026-09-06','REC032','B04','CNT007'),('BIL033','2026-09','2026-10-01','2026-10-10',3200.00,178.00,1424.00,150.00,0.00,4774.00,'paid','2026-10-03','REC033','B04','CNT007'),('BIL034','2026-10','2026-11-01','2026-11-10',3200.00,206.00,1648.00,150.00,0.00,4998.00,'paid','2026-11-07','REC034','B04','CNT007'),('BIL035','2026-11','2026-12-01','2026-12-10',3200.00,200.00,1600.00,150.00,400.00,5350.00,'pending',NULL,'REC035','B04','CNT007'),('BIL036','2026-07','2026-08-01','2026-08-10',2500.00,97.00,776.00,150.00,0.00,3426.00,'paid','2026-08-04','REC036','C01','CNT008'),('BIL037','2026-08','2026-09-01','2026-09-10',2500.00,110.00,880.00,150.00,0.00,3530.00,'paid','2026-09-05','REC037','C01','CNT008'),('BIL038','2026-09','2026-10-01','2026-10-10',2500.00,111.00,888.00,150.00,100.00,3638.00,'paid','2026-10-12','REC038','C01','CNT008'),('BIL039','2026-10','2026-11-01','2026-11-10',2500.00,108.00,864.00,150.00,0.00,3514.00,'paid','2026-11-05','REC039','C01','CNT008'),('BIL040','2026-11','2026-12-01','2026-12-10',2500.00,104.00,832.00,150.00,0.00,3482.00,'paid','2026-12-08','REC040','C01','CNT008'),('BIL041','2026-07','2026-08-01','2026-08-10',2500.00,113.00,904.00,150.00,0.00,3554.00,'paid','2026-08-04','REC041','C02','CNT009'),('BIL042','2026-08','2026-09-01','2026-09-10',2500.00,115.00,920.00,150.00,0.00,3570.00,'paid','2026-09-04','REC042','C02','CNT009'),('BIL043','2026-09','2026-10-01','2026-10-10',2500.00,74.00,592.00,150.00,0.00,3242.00,'paid','2026-10-08','REC043','C02','CNT009'),('BIL044','2026-10','2026-11-01','2026-11-10',2500.00,92.00,736.00,150.00,50.00,3436.00,'paid','2026-11-11','REC044','C02','CNT009'),('BIL045','2026-11','2026-12-01','2026-12-10',2500.00,114.00,912.00,150.00,250.00,3812.00,'pending',NULL,'REC045','C02','CNT009'),('BIL046','2026-08','2026-09-01','2026-09-10',2500.00,77.00,616.00,150.00,0.00,3266.00,'paid','2026-09-07','REC046','C03','CNT010'),('BIL047','2026-09','2026-10-01','2026-10-10',2500.00,88.00,704.00,150.00,0.00,3354.00,'paid','2026-10-06','REC047','C03','CNT010'),('BIL048','2026-10','2026-11-01','2026-11-10',2500.00,68.00,544.00,150.00,0.00,3194.00,'paid','2026-11-05','REC048','C03','CNT010'),('BIL049','2026-11','2026-12-01','2026-12-10',2500.00,62.00,496.00,150.00,0.00,3146.00,'paid','2026-12-05','REC049','C03','CNT010'),('BIL050','2026-07','2026-08-01','2026-08-10',3200.00,163.00,1304.00,150.00,0.00,4654.00,'paid','2026-08-06','REC050','B03','CNT011'),('BIL051','2026-08','2026-09-01','2026-09-10',3200.00,199.00,1592.00,150.00,0.00,4942.00,'paid','2026-09-09','REC051','B03','CNT011'),('BIL052','2026-09','2026-10-01','2026-10-10',3200.00,230.00,1840.00,150.00,0.00,5190.00,'paid','2026-10-04','REC052','B03','CNT011');
/*!40000 ALTER TABLE `bill` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `contract`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contract` (
  `contract_id` varchar(10) NOT NULL,
  `signed_date` date DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `move_out_date` date DEFAULT NULL,
  `deposit_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `contract_status` varchar(20) NOT NULL DEFAULT 'pending' COMMENT 'pending | active | terminated',
  `room_id` varchar(10) NOT NULL,
  `tenant_id` varchar(10) NOT NULL,
  PRIMARY KEY (`contract_id`),
  KEY `idx_contract_room` (`room_id`),
  KEY `idx_contract_tenant` (`tenant_id`),
  CONSTRAINT `fk_contract_room` FOREIGN KEY (`room_id`) REFERENCES `room` (`room_id`),
  CONSTRAINT `fk_contract_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenant` (`tenant_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `contract` WRITE;
/*!40000 ALTER TABLE `contract` DISABLE KEYS */;
INSERT INTO `contract` VALUES ('CNT001','2026-01-05','2026-01-05','2027-01-04',NULL,5000.00,'active','A01','T001'),('CNT002','2026-02-01','2026-02-01','2027-01-31',NULL,5000.00,'active','A02','T002'),('CNT003','2026-03-01','2026-03-01','2027-02-28',NULL,5000.00,'active','A03','T003'),('CNT004','2026-01-16','2026-01-16','2027-01-15',NULL,5000.00,'active','A05','T004'),('CNT005','2026-04-01','2026-04-01','2027-03-31',NULL,5000.00,'active','B01','T005'),('CNT006','2026-05-01','2026-05-01','2027-04-30',NULL,5000.00,'active','B02','T006'),('CNT007','2026-06-01','2026-06-01','2027-05-31',NULL,5000.00,'active','B04','T007'),('CNT008','2026-06-15','2026-06-15','2027-06-14',NULL,5000.00,'active','C01','T008'),('CNT009','2026-07-01','2026-07-01','2027-06-30',NULL,5000.00,'active','C02','T009'),('CNT010','2026-08-01','2026-08-01','2027-07-31',NULL,5000.00,'active','C03','T010'),('CNT011','2025-10-01','2025-10-01','2026-09-30','2026-09-30',5000.00,'terminated','B03','T011'),('CNT012','2025-06-01','2025-06-01','2026-05-31','2026-05-31',5000.00,'terminated','C04','T012'),('CNT013',NULL,'2026-12-18','2027-12-17',NULL,5000.00,'pending','A04','T013'),('CNT014',NULL,'2026-12-18','2027-12-17',NULL,5000.00,'pending','C04','T014');
/*!40000 ALTER TABLE `contract` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `maintenance_request`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `maintenance_request` (
  `request_id` varchar(10) NOT NULL,
  `description` text NOT NULL,
  `issue_image` varchar(255) DEFAULT NULL,
  `preferred_time` varchar(100) DEFAULT NULL,
  `request_date` date NOT NULL,
  `spare_part_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `repair_status` varchar(20) NOT NULL DEFAULT 'รอดำเนินการ' COMMENT 'รอดำเนินการ | รอคิวช่าง | กำลังดำเนินการ | เสร็จสิ้น | ยกเลิก',
  `admin_note` varchar(255) DEFAULT NULL,
  `completed_date` date DEFAULT NULL,
  `tenant_id` varchar(10) NOT NULL,
  `room_id` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`request_id`),
  KEY `idx_request_tenant` (`tenant_id`),
  KEY `fk_request_room` (`room_id`),
  CONSTRAINT `fk_request_room` FOREIGN KEY (`room_id`) REFERENCES `room` (`room_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_request_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenant` (`tenant_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `maintenance_request` WRITE;
/*!40000 ALTER TABLE `maintenance_request` DISABLE KEYS */;
INSERT INTO `maintenance_request` VALUES ('REQ001','แอร์มีน้ำหยดจากท่อ ไหลลงผนังห้อง','demo_issue_ac.jpg','เสาร์-อาทิตย์ ช่วงบ่าย','2026-12-15',0.00,'รอคิวช่าง','นัดช่างแอร์เข้าวันเสาร์ที่ 20 ธ.ค. เวลา 13:00',NULL,'T001','A01'),('REQ002','หลอดไฟห้องน้ำขาด',NULL,'ช่วงเย็นหลัง 18:00','2026-10-03',85.00,'เสร็จสิ้น','เปลี่ยนหลอด LED ใหม่แล้ว','2026-10-04','T001','A01'),('REQ003','ก๊อกน้ำอ่างล้างหน้ารั่วซึม',NULL,'สะดวกทุกวัน','2026-12-12',350.00,'กำลังดำเนินการ','สั่งอะไหล่ก๊อกใหม่ รอของ 1-2 วัน',NULL,'T003','A03'),('REQ004','พัดลมเพดานมีเสียงดังผิดปกติ',NULL,'ช่วงเช้า','2026-12-17',0.00,'รอดำเนินการ',NULL,NULL,'T005','B01'),('REQ005','ลูกบิดประตูห้องฝืด ล็อกยาก',NULL,'ช่วงบ่าย','2026-12-16',0.00,'รอดำเนินการ',NULL,NULL,'T008','C01'),('REQ006','ท่อน้ำทิ้งในห้องน้ำระบายช้า',NULL,'ช่วงเช้า','2026-11-20',200.00,'เสร็จสิ้น','ล้างท่อและเปลี่ยนตะแกรงกันกลิ่น','2026-11-22','T010','C03'),('REQ007','ปลั๊กไฟข้างเตียงใช้งานไม่ได้',NULL,'ช่วงเย็น','2026-09-08',120.00,'เสร็จสิ้น','เปลี่ยนเต้ารับใหม่','2026-09-09','T004','A05'),('REQ008','หน้าต่างปิดไม่สนิท มีลมเข้า',NULL,'วันเสาร์','2026-11-28',450.00,'เสร็จสิ้น','ปรับบานพับและเปลี่ยนยางขอบหน้าต่าง','2026-11-30','T002','A02'),('REQ009','เครื่องทำน้ำอุ่นไม่ร้อน',NULL,'ช่วงเช้า','2026-12-18',0.00,'รอดำเนินการ',NULL,NULL,'T009','C02');
/*!40000 ALTER TABLE `maintenance_request` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `parent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `parent` (
  `parent_id` varchar(10) NOT NULL,
  `tenant_id` varchar(10) NOT NULL,
  `parent_fname` varchar(50) DEFAULT NULL,
  `parent_lname` varchar(50) DEFAULT NULL,
  `relation_tenant` varchar(50) DEFAULT NULL,
  `parent_phone` varchar(10) DEFAULT NULL,
  `parent_address` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`parent_id`),
  KEY `idx_parent_tenant` (`tenant_id`),
  CONSTRAINT `fk_parent_tenant` FOREIGN KEY (`tenant_id`) REFERENCES `tenant` (`tenant_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `parent` WRITE;
/*!40000 ALTER TABLE `parent` DISABLE KEYS */;
INSERT INTO `parent` VALUES ('P001','T001','ประเสริฐ','ใจดี','บิดา','0810000001','123 ถ.สุขุมวิท กรุงเทพฯ'),('P002','T002','มาลี','รักเรียน','มารดา','0810000002','45 ถ.พหลโยธิน กรุงเทพฯ'),('P003','T003','วิรัช','มั่นคง','บิดา','0810000003','78 ถ.มิตรภาพ ขอนแก่น'),('P004','T004','สมศรี','มานะ','มารดา','0810000004','99 ถ.เพชรเกษม นครปฐม'),('P005','T005','บัญชา','กล้าหาญ','บิดา','0810000005','12 ถ.นิมมานเหมินท์ เชียงใหม่'),('P006','T006','ดวงใจ','ศรีสุข','มารดา','0810000006','55 ถ.ศรีโสธร ฉะเชิงเทรา'),('P007','T007','ธนา','ดีงาม','บิดา','0810000007','67 ถ.ศรีจันทร์ ขอนแก่น'),('P008','T008','นงเยาว์','แจ่มใส','มารดา','0810000008','101 ถ.เพชรบุรี กรุงเทพฯ'),('P009','T009','สมเกียรติ','วงษ์สว่าง','บิดา','0810000009','88 ถ.สุขสวัสดิ์ สมุทรปราการ'),('P010','T010','ลำไย','พรหมมา','มารดา','0810000010','33 ถ.สุรนารี นครราชสีมา'),('P011','T011','สมพร','ทองดี','บิดา','0811112222','7 ถ.ราชดำเนิน นครศรีธรรมราช'),('P013','T013','วันชัย','ศักดิ์ดี','บิดา','0819998888','15 ถ.มหิดล เชียงใหม่'),('P014','T014','อรุณี','แก้วใส','มารดา','0817776666','200 ถ.ธนะรัชต์ นครราชสีมา');
/*!40000 ALTER TABLE `parent` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `payment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment` (
  `payment_id` varchar(10) NOT NULL,
  `payment_date` datetime NOT NULL,
  `total_paid` decimal(10,2) NOT NULL DEFAULT 0.00,
  `slip_image` varchar(255) DEFAULT NULL,
  `verify_status` varchar(20) NOT NULL DEFAULT 'pending' COMMENT 'pending | verified | rejected',
  `admin_note` varchar(255) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `bill_id` varchar(10) NOT NULL,
  PRIMARY KEY (`payment_id`),
  KEY `idx_payment_bill` (`bill_id`),
  CONSTRAINT `fk_payment_bill` FOREIGN KEY (`bill_id`) REFERENCES `bill` (`bill_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `payment` WRITE;
/*!40000 ALTER TABLE `payment` DISABLE KEYS */;
INSERT INTO `payment` VALUES ('PAY001','2026-08-08 09:17:00',4834.00,'demo_slip.png','verified',NULL,'2026-08-08 12:17:00','BIL001'),('PAY002','2026-09-07 17:07:00',5682.00,'demo_slip.png','verified',NULL,'2026-09-07 20:07:00','BIL002'),('PAY003','2026-10-08 08:18:00',4946.00,'demo_slip.png','verified',NULL,'2026-10-08 11:18:00','BIL003'),('PAY004','2026-11-04 11:27:00',5218.00,'demo_slip.png','verified',NULL,'2026-11-04 14:27:00','BIL004'),('PAY005','2026-08-05 12:43:00',4802.00,'demo_slip.png','verified',NULL,'2026-08-05 15:43:00','BIL006'),('PAY006','2026-09-08 10:41:00',5578.00,'demo_slip.png','verified',NULL,'2026-09-08 13:41:00','BIL007'),('PAY007','2026-10-03 21:24:00',5650.00,'demo_slip.png','verified',NULL,'2026-10-04 00:24:00','BIL008'),('PAY008','2026-11-06 20:10:00',5538.00,'demo_slip.png','verified',NULL,'2026-11-06 23:10:00','BIL009'),('PAY009','2026-12-12 18:27:00',5174.00,'demo_slip.png','verified',NULL,'2026-12-12 21:27:00','BIL010'),('PAY010','2026-08-06 21:12:00',5122.00,'demo_slip.png','verified',NULL,'2026-08-07 00:12:00','BIL011'),('PAY011','2026-09-07 09:08:00',5058.00,'demo_slip.png','verified',NULL,'2026-09-07 12:08:00','BIL012'),('PAY012','2026-10-04 15:06:00',5450.00,'demo_slip.png','verified',NULL,'2026-10-04 18:06:00','BIL013'),('PAY013','2026-11-08 18:38:00',5522.00,'demo_slip.png','verified',NULL,'2026-11-08 21:38:00','BIL014'),('PAY014','2026-12-05 21:05:00',5378.00,'demo_slip.png','verified',NULL,'2026-12-06 00:05:00','BIL015'),('PAY015','2026-08-08 14:39:00',5330.00,'demo_slip.png','verified',NULL,'2026-08-08 17:39:00','BIL016'),('PAY016','2026-09-04 08:56:00',4898.00,'demo_slip.png','verified',NULL,'2026-09-04 11:56:00','BIL017'),('PAY017','2026-10-08 17:16:00',5194.00,'demo_slip.png','verified',NULL,'2026-10-08 20:16:00','BIL018'),('PAY018','2026-11-09 20:20:00',4994.00,'demo_slip.png','verified',NULL,'2026-11-09 23:20:00','BIL019'),('PAY019','2026-12-08 15:23:00',5442.00,'demo_slip.png','pending',NULL,NULL,'BIL020'),('PAY020','2026-08-05 09:02:00',5382.00,'demo_slip.png','verified',NULL,'2026-08-05 12:02:00','BIL021'),('PAY021','2026-09-06 15:58:00',5174.00,'demo_slip.png','verified',NULL,'2026-09-06 18:58:00','BIL022'),('PAY022','2026-10-04 15:44:00',5254.00,'demo_slip.png','verified',NULL,'2026-10-04 18:44:00','BIL023'),('PAY023','2026-11-07 11:55:00',5126.00,'demo_slip.png','verified',NULL,'2026-11-07 14:55:00','BIL024'),('PAY024','2026-12-07 11:30:00',4678.00,'demo_slip.png','verified',NULL,'2026-12-07 14:30:00','BIL025'),('PAY025','2026-08-07 08:55:00',5366.00,'demo_slip.png','verified',NULL,'2026-08-07 11:55:00','BIL026'),('PAY026','2026-09-08 14:42:00',5014.00,'demo_slip.png','verified',NULL,'2026-09-08 17:42:00','BIL027'),('PAY027','2026-10-04 18:16:00',5054.00,'demo_slip.png','verified',NULL,'2026-10-04 21:16:00','BIL028'),('PAY028','2026-11-05 12:44:00',5430.00,'demo_slip.png','verified',NULL,'2026-11-05 15:44:00','BIL029'),('PAY029','2026-12-07 18:33:00',4318.00,'demo_slip.png','rejected','ยอดเงินในสลิปไม่ตรงกับยอดบิล กรุณาโอนส่วนที่ขาดและส่งสลิปใหม่','2026-12-07 18:30:00','BIL030'),('PAY030','2026-08-07 16:35:00',5382.00,'demo_slip.png','verified',NULL,'2026-08-07 19:35:00','BIL031'),('PAY031','2026-09-06 16:38:00',5318.00,'demo_slip.png','verified',NULL,'2026-09-06 19:38:00','BIL032'),('PAY032','2026-10-03 18:01:00',4774.00,'demo_slip.png','verified',NULL,'2026-10-03 21:01:00','BIL033'),('PAY033','2026-11-07 15:47:00',4998.00,'demo_slip.png','verified',NULL,'2026-11-07 18:47:00','BIL034'),('PAY034','2026-08-04 19:39:00',3426.00,'demo_slip.png','verified',NULL,'2026-08-04 22:39:00','BIL036'),('PAY035','2026-09-05 20:35:00',3530.00,'demo_slip.png','verified',NULL,'2026-09-05 23:35:00','BIL037'),('PAY036','2026-10-12 14:20:00',3638.00,'demo_slip.png','verified',NULL,'2026-10-12 17:20:00','BIL038'),('PAY037','2026-11-05 19:23:00',3514.00,'demo_slip.png','verified',NULL,'2026-11-05 22:23:00','BIL039'),('PAY038','2026-12-08 16:04:00',3482.00,'demo_slip.png','verified',NULL,'2026-12-08 19:04:00','BIL040'),('PAY039','2026-08-04 15:48:00',3554.00,'demo_slip.png','verified',NULL,'2026-08-04 18:48:00','BIL041'),('PAY040','2026-09-04 09:25:00',3570.00,'demo_slip.png','verified',NULL,'2026-09-04 12:25:00','BIL042'),('PAY041','2026-10-08 21:28:00',3242.00,'demo_slip.png','verified',NULL,'2026-10-09 00:28:00','BIL043'),('PAY042','2026-11-11 10:32:00',3436.00,'demo_slip.png','verified',NULL,'2026-11-11 13:32:00','BIL044'),('PAY043','2026-12-15 08:06:00',3812.00,'demo_slip.png','pending',NULL,NULL,'BIL045'),('PAY044','2026-09-07 13:35:00',3266.00,'demo_slip.png','verified',NULL,'2026-09-07 16:35:00','BIL046'),('PAY045','2026-10-06 08:18:00',3354.00,'demo_slip.png','verified',NULL,'2026-10-06 11:18:00','BIL047'),('PAY046','2026-11-05 12:56:00',3194.00,'demo_slip.png','verified',NULL,'2026-11-05 15:56:00','BIL048'),('PAY047','2026-12-05 18:05:00',3146.00,'demo_slip.png','verified',NULL,'2026-12-05 21:05:00','BIL049'),('PAY048','2026-08-06 17:49:00',4654.00,'demo_slip.png','verified',NULL,'2026-08-06 20:49:00','BIL050'),('PAY049','2026-09-09 18:25:00',4942.00,'demo_slip.png','verified',NULL,'2026-09-09 21:25:00','BIL051'),('PAY050','2026-10-04 16:33:00',5190.00,'demo_slip.png','verified',NULL,'2026-10-04 19:33:00','BIL052');
/*!40000 ALTER TABLE `payment` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `room`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room` (
  `room_id` varchar(10) NOT NULL,
  `floor` int(11) NOT NULL DEFAULT 1,
  `room_type` varchar(50) NOT NULL,
  `monthly_rent` decimal(10,2) NOT NULL DEFAULT 0.00,
  `room_status` varchar(20) NOT NULL DEFAULT 'ว่าง' COMMENT 'ว่าง | ไม่ว่าง | จอง | ปิดปรับปรุง',
  PRIMARY KEY (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `room` WRITE;
/*!40000 ALTER TABLE `room` DISABLE KEYS */;
INSERT INTO `room` VALUES ('A01',1,'ห้องแอร์',3500.00,'ไม่ว่าง'),('A02',1,'ห้องแอร์',3500.00,'ไม่ว่าง'),('A03',1,'ห้องแอร์',3500.00,'ไม่ว่าง'),('A04',1,'ห้องแอร์',3500.00,'จอง'),('A05',1,'ห้องแอร์',3500.00,'ไม่ว่าง'),('B01',2,'ห้องแอร์',3200.00,'ไม่ว่าง'),('B02',2,'ห้องแอร์',3200.00,'ไม่ว่าง'),('B03',2,'ห้องแอร์',3200.00,'ว่าง'),('B04',2,'ห้องแอร์',3200.00,'ไม่ว่าง'),('B05',2,'ห้องแอร์',3200.00,'ว่าง'),('C01',3,'ห้องพัดลม',2500.00,'ไม่ว่าง'),('C02',3,'ห้องพัดลม',2500.00,'ไม่ว่าง'),('C03',3,'ห้องพัดลม',2500.00,'ไม่ว่าง'),('C04',3,'ห้องพัดลม',2500.00,'จอง'),('C05',3,'ห้องพัดลม',2500.00,'ปิดปรับปรุง');
/*!40000 ALTER TABLE `room` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `room_asset`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `room_asset` (
  `asset_id` varchar(10) NOT NULL,
  `room_id` varchar(10) NOT NULL,
  `asset_name` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `asset_condition` varchar(50) NOT NULL DEFAULT 'ปกติ',
  PRIMARY KEY (`asset_id`),
  KEY `idx_asset_room` (`room_id`),
  CONSTRAINT `fk_asset_room` FOREIGN KEY (`room_id`) REFERENCES `room` (`room_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `room_asset` WRITE;
/*!40000 ALTER TABLE `room_asset` DISABLE KEYS */;
INSERT INTO `room_asset` VALUES ('AS001','A01','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS002','A01','ตู้เสื้อผ้า',1,'ปกติ'),('AS003','A01','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS004','A01','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS005','A01','เครื่องปรับอากาศ 12,000 BTU',1,'ปกติ'),('AS006','A02','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS007','A02','ตู้เสื้อผ้า',1,'ปกติ'),('AS008','A02','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS009','A02','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS010','A02','เครื่องปรับอากาศ 12,000 BTU',1,'ปกติ'),('AS011','A03','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS012','A03','ตู้เสื้อผ้า',1,'ปกติ'),('AS013','A03','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS014','A03','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS015','A03','เครื่องปรับอากาศ 12,000 BTU',1,'ปกติ'),('AS016','A04','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS017','A04','ตู้เสื้อผ้า',1,'ปกติ'),('AS018','A04','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS019','A04','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS020','A04','เครื่องปรับอากาศ 12,000 BTU',1,'ปกติ'),('AS021','A05','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS022','A05','ตู้เสื้อผ้า',1,'ปกติ'),('AS023','A05','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS024','A05','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS025','A05','เครื่องปรับอากาศ 12,000 BTU',1,'ปกติ'),('AS026','B01','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS027','B01','ตู้เสื้อผ้า',1,'ปกติ'),('AS028','B01','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS029','B01','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS030','B01','เครื่องปรับอากาศ 12,000 BTU',1,'ปกติ'),('AS031','B02','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS032','B02','ตู้เสื้อผ้า',1,'ปกติ'),('AS033','B02','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS034','B02','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS035','B02','เครื่องปรับอากาศ 12,000 BTU',1,'ปกติ'),('AS036','B03','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS037','B03','ตู้เสื้อผ้า',1,'ปกติ'),('AS038','B03','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS039','B03','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS040','B03','เครื่องปรับอากาศ 12,000 BTU',1,'ปกติ'),('AS041','B04','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS042','B04','ตู้เสื้อผ้า',1,'ปกติ'),('AS043','B04','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS044','B04','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS045','B04','เครื่องปรับอากาศ 12,000 BTU',1,'ปกติ'),('AS046','B05','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS047','B05','ตู้เสื้อผ้า',1,'ปกติ'),('AS048','B05','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS049','B05','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS050','B05','เครื่องปรับอากาศ 12,000 BTU',1,'ปกติ'),('AS051','C01','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS052','C01','ตู้เสื้อผ้า',1,'ปกติ'),('AS053','C01','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS054','C01','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS055','C01','พัดลมติดผนัง',1,'ปกติ'),('AS056','C02','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS057','C02','ตู้เสื้อผ้า',1,'ปกติ'),('AS058','C02','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS059','C02','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS060','C02','พัดลมติดผนัง',1,'ปกติ'),('AS061','C03','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS062','C03','ตู้เสื้อผ้า',1,'ปกติ'),('AS063','C03','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS064','C03','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS065','C03','พัดลมติดผนัง',1,'ปกติ'),('AS066','C04','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS067','C04','ตู้เสื้อผ้า',1,'ปกติ'),('AS068','C04','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS069','C04','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS070','C04','พัดลมติดผนัง',1,'ปกติ'),('AS071','C05','เตียง 5 ฟุต พร้อมที่นอน',1,'ปกติ'),('AS072','C05','ตู้เสื้อผ้า',1,'ปกติ'),('AS073','C05','โต๊ะทำงานพร้อมเก้าอี้',1,'ปกติ'),('AS074','C05','เครื่องทำน้ำอุ่น',1,'ปกติ'),('AS075','C05','พัดลมติดผนัง',1,'ชำรุด');
/*!40000 ALTER TABLE `room_asset` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `setting`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `setting` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `setting` WRITE;
/*!40000 ALTER TABLE `setting` DISABLE KEYS */;
INSERT INTO `setting` VALUES ('bank_account','123-4-56789-0'),('bank_account_name','หอพักฉัตรศิริกาญจน์'),('bank_name','ธนาคารไทยพาณิชย์ (SCB)'),('deposit_default','5000'),('dorm_address','99/9 ถนนพหลโยธิน แขวงลาดยาว เขตจตุจักร กรุงเทพฯ 10900'),('dorm_name','หอพักฉัตรศิริกาญจน์'),('dorm_phone','02-123-4567'),('due_day','10'),('electric_rate','8'),('penalty_cap','1500'),('penalty_per_day','50'),('water_flat','150');
/*!40000 ALTER TABLE `setting` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `tenant`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tenant` (
  `tenant_id` varchar(10) NOT NULL,
  `tenant_username` varchar(50) NOT NULL,
  `tenant_password` varchar(255) NOT NULL,
  `tenant_fname` varchar(50) NOT NULL,
  `tenant_lname` varchar(50) NOT NULL,
  `tenant_phone` varchar(10) DEFAULT NULL,
  `tenant_lineid` varchar(50) DEFAULT NULL,
  `tenant_status` varchar(20) NOT NULL DEFAULT 'pending' COMMENT 'pending | active | inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`tenant_id`),
  UNIQUE KEY `uq_tenant_username` (`tenant_username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `tenant` WRITE;
/*!40000 ALTER TABLE `tenant` DISABLE KEYS */;
INSERT INTO `tenant` VALUES ('T001','tenant','$2y$10$BmH19yHyrkWRl7pS/ZDEM.GtjCBgZ.5ZipOSPAlTy/ZC44WN0ALRO','สมชาย','ใจดี','0811111111','tenant.line','active','2026-01-05 10:00:00'),('T002','somying','$2y$10$7WFtVCucPAt1jgZx38HCq.rTwcvTqppEQgQdV4UBDVEtxgmIugbqS','สมหญิง','รักเรียน','0822222222','somying.line','active','2026-02-01 10:00:00'),('T003','manop','$2y$10$wr.1s2FfQ.Sj40ue3Z58EeNJocTp6A2ziP.GG3L2v0iKLLBKcXp2O','มานพ','มั่นคง','0833333333','manop.line','active','2026-03-01 10:00:00'),('T004','kanda','$2y$10$Uj0BSeMtwcV31XwJHonK7exbqA4IVj5LtHodbnYL3WBL5tdRj3sgS','กานดา','มานะ','0844444444','kanda.line','active','2026-01-16 10:00:00'),('T005','wichai','$2y$10$e8zamzhBUxlZPvnGnE/8iuyeTjjDk4CWCjmEhUNMGLmCCVkc7tm6K','วิชัย','กล้าหาญ','0855555555','wichai.line','active','2026-04-01 10:00:00'),('T006','suchada','$2y$10$w..oOZUMb.XDH8le1qLl6ujOYA.n9brcP1GBtndJJQkxhww17ZBYm','สุชาดา','ศรีสุข','0866666666','suchada.line','active','2026-05-01 10:00:00'),('T007','thanapon','$2y$10$BOpGtCRQUDEy6o1CIWcxw.atxFh5ScyvQTgDn2M5fLuwB4BEhRQOy','ธนพล','ดีงาม','0877777777','thanapon.line','active','2026-06-01 10:00:00'),('T008','napa','$2y$10$VV.anwoDjXWdtvdZ.PGUA.Nif57MGq5xNLgePhbmpmtWKvMihmd9C','นภา','แจ่มใส','0888888888','napa.line','active','2026-06-15 10:00:00'),('T009','anucha','$2y$10$OoLOugoAMjPtEgMRsI7jDemMEUc1oI2vq7HDB1h2JOdVc7oSIecwG','อนุชา','วงษ์สว่าง','0899999999','anucha.line','active','2026-07-01 10:00:00'),('T010','rattana','$2y$10$yWqpVBwdaD.saxeokBjhROtkaeDddifiFRL8vFrPPaWkZW6u5UAie','รัตนา','พรหมมา','0800000000','rattana.line','active','2026-08-01 10:00:00'),('T011','piya','$2y$10$KlL7aIVt0.ySHLcYi2Ek8.E9J3CqiYfoiAGWWAIILYY51pnROjxtG','ปิยะ','ทองดี','0861234567','piya.line','inactive','2025-10-01 10:00:00'),('T012','siriporn','$2y$10$ua8j.EGMMq8xZx5ZJ/774OCb25Fztz/P9cyym05vF2vh4g40q8.wu','ศิริพร','บุญมา','0867654321','siriporn.line','inactive','2025-06-01 10:00:00'),('T013','kitti','$2y$10$wtRFUPuAWMDwkvjs1OWg9ei3ylC1thaAFswMjW6Sr7wW7r6Mv/2Wu','กิตติ','ศักดิ์ดี','0912345678','kitti.line','pending','2026-12-18 18:21:08'),('T014','pimchanok','$2y$10$0qKw8Zb28ia32kKtKGeo8OMD0gI4nvZYHugMsHpVKa3.bLXBJGoAq','พิมพ์ชนก','แก้วใส','0923456789','pimchanok.line','pending','2026-12-18 17:21:08');
/*!40000 ALTER TABLE `tenant` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `utility_record`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `utility_record` (
  `record_id` varchar(10) NOT NULL,
  `room_id` varchar(10) NOT NULL,
  `record_date` date NOT NULL,
  `prev_meter` decimal(10,2) NOT NULL DEFAULT 0.00,
  `electric_meter` decimal(10,2) NOT NULL DEFAULT 0.00,
  `electric_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `water_rate` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'ค่าน้ำเหมาจ่ายต่อเดือน',
  PRIMARY KEY (`record_id`),
  KEY `idx_record_room` (`room_id`,`record_date`),
  CONSTRAINT `fk_record_room` FOREIGN KEY (`room_id`) REFERENCES `room` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `utility_record` WRITE;
/*!40000 ALTER TABLE `utility_record` DISABLE KEYS */;
INSERT INTO `utility_record` VALUES ('REC001','A01','2026-08-01',2735.00,2883.00,8.00,150.00),('REC002','A01','2026-09-01',2883.00,3137.00,8.00,150.00),('REC003','A01','2026-10-01',3137.00,3299.00,8.00,150.00),('REC004','A01','2026-11-01',3299.00,3495.00,8.00,150.00),('REC005','A01','2026-12-01',3495.00,3681.00,8.00,150.00),('REC006','A02','2026-08-01',1571.00,1715.00,8.00,150.00),('REC007','A02','2026-09-01',1715.00,1956.00,8.00,150.00),('REC008','A02','2026-10-01',1956.00,2206.00,8.00,150.00),('REC009','A02','2026-11-01',2206.00,2442.00,8.00,150.00),('REC010','A02','2026-12-01',2442.00,2620.00,8.00,150.00),('REC011','A03','2026-08-01',1181.00,1365.00,8.00,150.00),('REC012','A03','2026-09-01',1365.00,1541.00,8.00,150.00),('REC013','A03','2026-10-01',1541.00,1766.00,8.00,150.00),('REC014','A03','2026-11-01',1766.00,2000.00,8.00,150.00),('REC015','A03','2026-12-01',2000.00,2216.00,8.00,150.00),('REC016','A05','2026-08-01',2653.00,2863.00,8.00,150.00),('REC017','A05','2026-09-01',2863.00,3019.00,8.00,150.00),('REC018','A05','2026-10-01',3019.00,3212.00,8.00,150.00),('REC019','A05','2026-11-01',3212.00,3380.00,8.00,150.00),('REC020','A05','2026-12-01',3380.00,3604.00,8.00,150.00),('REC021','B01','2026-08-01',2729.00,2983.00,8.00,150.00),('REC022','B01','2026-09-01',2983.00,3211.00,8.00,150.00),('REC023','B01','2026-10-01',3211.00,3449.00,8.00,150.00),('REC024','B01','2026-11-01',3449.00,3671.00,8.00,150.00),('REC025','B01','2026-12-01',3671.00,3837.00,8.00,150.00),('REC026','B02','2026-08-01',2407.00,2659.00,8.00,150.00),('REC027','B02','2026-09-01',2659.00,2867.00,8.00,150.00),('REC028','B02','2026-10-01',2867.00,3080.00,8.00,150.00),('REC029','B02','2026-11-01',3080.00,3340.00,8.00,150.00),('REC030','B02','2026-12-01',3340.00,3586.00,8.00,150.00),('REC031','B04','2026-08-01',1022.00,1276.00,8.00,150.00),('REC032','B04','2026-09-01',1276.00,1522.00,8.00,150.00),('REC033','B04','2026-10-01',1522.00,1700.00,8.00,150.00),('REC034','B04','2026-11-01',1700.00,1906.00,8.00,150.00),('REC035','B04','2026-12-01',1906.00,2106.00,8.00,150.00),('REC036','C01','2026-08-01',2153.00,2250.00,8.00,150.00),('REC037','C01','2026-09-01',2250.00,2360.00,8.00,150.00),('REC038','C01','2026-10-01',2360.00,2471.00,8.00,150.00),('REC039','C01','2026-11-01',2471.00,2579.00,8.00,150.00),('REC040','C01','2026-12-01',2579.00,2683.00,8.00,150.00),('REC041','C02','2026-08-01',1574.00,1687.00,8.00,150.00),('REC042','C02','2026-09-01',1687.00,1802.00,8.00,150.00),('REC043','C02','2026-10-01',1802.00,1876.00,8.00,150.00),('REC044','C02','2026-11-01',1876.00,1968.00,8.00,150.00),('REC045','C02','2026-12-01',1968.00,2082.00,8.00,150.00),('REC046','C03','2026-09-01',2753.00,2830.00,8.00,150.00),('REC047','C03','2026-10-01',2830.00,2918.00,8.00,150.00),('REC048','C03','2026-11-01',2918.00,2986.00,8.00,150.00),('REC049','C03','2026-12-01',2986.00,3048.00,8.00,150.00),('REC050','B03','2026-08-01',819.00,982.00,8.00,150.00),('REC051','B03','2026-09-01',982.00,1181.00,8.00,150.00),('REC052','B03','2026-10-01',1181.00,1411.00,8.00,150.00);
/*!40000 ALTER TABLE `utility_record` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

