-- MySQL dump 10.13  Distrib 8.0.41, for Win64 (x86_64)
--
-- Host: localhost    Database: controle_operacional
-- ------------------------------------------------------
-- Server version	9.1.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `avaliacoes_semestrais`
--

DROP TABLE IF EXISTS `avaliacoes_semestrais`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `avaliacoes_semestrais` (
  `id` int NOT NULL AUTO_INCREMENT,
  `regional_codigo` int NOT NULL,
  `periodo_inicio` date NOT NULL,
  `periodo_fim` date NOT NULL,
  `semestre` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('em_andamento','finalizada') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'em_andamento',
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `periodo_regional` (`regional_codigo`,`periodo_inicio`,`periodo_fim`),
  KEY `idx_regional` (`regional_codigo`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `avaliacoes_semestrais`
--

LOCK TABLES `avaliacoes_semestrais` WRITE;
/*!40000 ALTER TABLE `avaliacoes_semestrais` DISABLE KEYS */;
INSERT INTO `avaliacoes_semestrais` VALUES (9,4,'2025-08-01','2026-01-31','Ago25-Jan26','em_andamento','2026-01-05 23:32:37'),(11,2,'2025-08-01','2026-01-31','Ago25-Jan26','em_andamento','2026-01-05 23:59:13');
/*!40000 ALTER TABLE `avaliacoes_semestrais` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `caveiras`
--

DROP TABLE IF EXISTS `caveiras`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `caveiras` (
  `codigo` int NOT NULL AUTO_INCREMENT,
  `regional_id` int NOT NULL,
  `posicao` int NOT NULL,
  `tipo` enum('Titular','Suplente') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nome_colete` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `data_entrada` timestamp NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Quando entrou na equipe',
  `data_saida` timestamp NULL DEFAULT NULL COMMENT 'Quando saiu da equipe (NULL = ainda ativo)',
  `status` enum('ativo','inativo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'ativo' COMMENT 'Status atual do caveira',
  `observacoes` text COLLATE utf8mb4_unicode_ci COMMENT 'Notas sobre o caveira',
  PRIMARY KEY (`codigo`),
  UNIQUE KEY `unique_posicao` (`regional_id`,`tipo`,`posicao`),
  KEY `idx_regional` (`regional_id`),
  KEY `idx_status` (`status`),
  KEY `idx_data_entrada` (`data_entrada`),
  KEY `idx_data_saida` (`data_saida`),
  CONSTRAINT `caveiras_ibfk_1` FOREIGN KEY (`regional_id`) REFERENCES `regionais` (`codigo`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=246 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `caveiras`
--

LOCK TABLES `caveiras` WRITE;
/*!40000 ALTER TABLE `caveiras` DISABLE KEYS */;
INSERT INTO `caveiras` VALUES (1,2,1,'Titular','Nailton','2025-12-16 00:17:36','2025-12-21 22:54:46',NULL,'ativo',NULL),(22,2,2,'Titular','Jr.Napiwoski','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(23,2,3,'Titular','Simplício Jr','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(24,2,4,'Titular','Kennedy','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(26,2,6,'Titular','Gordinho','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(28,2,8,'Titular','Moreira','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(30,2,9,'Titular','Lima','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(32,2,10,'Titular','Miranha','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(33,2,7,'Titular','Vianey','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(34,2,5,'Titular','Ribeiro','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(35,2,5,'Suplente','Fabiano H','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(36,2,1,'Suplente','Bob','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(37,2,10,'Suplente','Wesley','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(38,2,2,'Suplente','João Paulo','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(39,2,9,'Suplente','Rato','2025-12-17 03:19:49','2025-12-21 22:54:46',NULL,'ativo',NULL),(41,3,1,'Titular','Batistti','2025-12-17 04:18:31','2025-12-21 22:54:46',NULL,'ativo',NULL),(202,3,2,'Titular','Paje','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(203,3,3,'Titular','Romão','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(204,3,4,'Titular','Supera','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(205,3,5,'Titular','Emanuel','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(206,3,6,'Titular','Calixto','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(208,3,8,'Titular','Raryson','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(209,3,9,'Titular','Bugão','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(211,3,1,'Suplente','Michael','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(212,3,2,'Suplente','Ibraim','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(213,3,3,'Suplente','Sorriso','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(214,3,4,'Suplente','Israel','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(215,3,7,'Titular','Edivan','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(216,3,6,'Suplente','Souza','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(218,3,8,'Suplente','Garcia','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(219,3,9,'Suplente','Kawahisa','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(220,3,10,'Suplente','Assis','2025-12-17 23:44:11','2025-12-21 22:54:46',NULL,'ativo',NULL),(221,4,1,'Titular','Allan','2026-01-05 23:34:02','2026-01-05 23:34:02',NULL,'ativo',NULL),(222,4,4,'Titular','Chris','2026-01-05 23:34:02','2026-01-05 23:34:02',NULL,'ativo',NULL),(223,4,6,'Titular','Fidel','2026-01-05 23:34:02','2026-01-05 23:34:02',NULL,'ativo',NULL),(224,4,3,'Titular','Makoto','2026-01-05 23:34:02','2026-01-05 23:34:02',NULL,'ativo',NULL),(225,4,9,'Titular','Styve','2026-01-05 23:34:02','2026-01-05 23:34:02',NULL,'ativo',NULL),(226,4,7,'Titular','Jheovane Melo','2026-01-05 23:34:02','2026-01-05 23:34:02',NULL,'ativo',NULL),(227,4,2,'Titular','Viga','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(228,4,5,'Titular','Rodrigues','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(229,4,8,'Titular','Vitor','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(230,4,10,'Titular','Feitosa','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(231,4,1,'Suplente','Glauber','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(232,4,2,'Suplente','Barros','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(233,4,3,'Suplente','Evaldo Costa','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(234,4,4,'Suplente','Bebê','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(235,4,5,'Suplente','Adamis Ghost','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(236,4,6,'Suplente','Rodrigo Cruz','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(237,4,7,'Suplente','Humberto','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(238,4,8,'Suplente','Pirata','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(239,4,9,'Suplente','Jurandir','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(240,4,10,'Suplente','Azevedo','2026-01-05 23:41:25','2026-01-05 23:41:25',NULL,'ativo',NULL),(241,2,3,'Suplente','Alex Masp','2026-01-06 00:28:28','2026-01-06 00:28:28',NULL,'ativo',NULL),(242,2,4,'Suplente','Lucas','2026-01-06 00:28:28','2026-01-06 00:28:28',NULL,'ativo',NULL),(243,2,6,'Suplente','Arilson','2026-01-06 00:28:28','2026-01-06 00:28:28',NULL,'ativo',NULL),(244,2,7,'Suplente','Sergio H','2026-01-06 00:28:28','2026-01-06 00:28:28',NULL,'ativo',NULL),(245,2,8,'Suplente','Eduardo','2026-01-06 00:28:28','2026-01-06 00:28:28',NULL,'ativo',NULL);
/*!40000 ALTER TABLE `caveiras` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `comandos`
--

DROP TABLE IF EXISTS `comandos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comandos` (
  `codigo` int NOT NULL AUTO_INCREMENT,
  `comando` varchar(100) NOT NULL,
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`codigo`),
  UNIQUE KEY `comando` (`comando`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comandos`
--

LOCK TABLES `comandos` WRITE;
/*!40000 ALTER TABLE `comandos` DISABLE KEYS */;
INSERT INTO `comandos` VALUES (1,'XXXI','2025-12-08 02:36:00'),(2,'XXXII','2025-12-25 02:27:48');
/*!40000 ALTER TABLE `comandos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `divisoes`
--

DROP TABLE IF EXISTS `divisoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `divisoes` (
  `codigo` int NOT NULL AUTO_INCREMENT,
  `nome_divisao` varchar(100) NOT NULL,
  `regional_id` int NOT NULL,
  `comando_id` int NOT NULL,
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`codigo`),
  KEY `idx_regional` (`regional_id`),
  KEY `idx_comando` (`comando_id`),
  CONSTRAINT `divisoes_ibfk_1` FOREIGN KEY (`regional_id`) REFERENCES `regionais` (`codigo`) ON DELETE CASCADE,
  CONSTRAINT `divisoes_ibfk_2` FOREIGN KEY (`comando_id`) REFERENCES `comandos` (`codigo`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `divisoes`
--

LOCK TABLES `divisoes` WRITE;
/*!40000 ALTER TABLE `divisoes` DISABLE KEYS */;
INSERT INTO `divisoes` VALUES (1,'Sinop',1,1,'2025-12-08 02:40:06'),(2,'JI-PARANÁ',2,1,'2025-12-08 02:42:11'),(3,'Vilhena',2,1,'2025-12-09 01:24:20'),(4,'Pimenta Bueno',2,1,'2025-12-09 01:24:32'),(5,'Cacoal',2,1,'2025-12-09 01:24:40'),(6,'Ariquemes',2,1,'2025-12-09 01:25:35'),(7,'Porto Velho',2,1,'2025-12-09 01:25:54'),(8,'Alta Floresta',1,1,'2025-12-09 01:27:35'),(9,'Colider',1,1,'2025-12-09 01:27:46'),(10,'Ipiranga do Norte',1,1,'2025-12-09 01:28:03'),(11,'Lucas dom Rio Verde',1,1,'2025-12-09 01:28:18'),(12,'Nova Mutum',1,1,'2025-12-09 01:28:38'),(13,'Sorriso',1,1,'2025-12-09 01:28:48'),(14,'Sorriso Centro',1,1,'2025-12-09 01:28:58'),(15,'Barra do Garças',3,1,'2025-12-09 01:30:51'),(16,'Brasnorte',3,1,'2025-12-09 01:31:01'),(17,'Campo Novo do Parecís',3,1,'2025-12-09 01:31:19'),(18,'Cuiabá',3,1,'2025-12-09 01:32:11'),(19,'Juara',3,1,'2025-12-09 01:32:23'),(20,'Juína',3,1,'2025-12-09 01:32:34'),(21,'Tangará da Serra',3,1,'2025-12-09 01:32:48'),(22,'Varzea Grande',3,1,'2025-12-09 01:33:02'),(23,'Acre',4,1,'2025-12-09 01:33:18'),(24,'Cruzeiro do Sul',4,1,'2025-12-09 01:33:32'),(25,'Boca do Acre',4,1,'2025-12-09 01:33:43');
/*!40000 ALTER TABLE `divisoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `eventos_caveira`
--

DROP TABLE IF EXISTS `eventos_caveira`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `eventos_caveira` (
  `id` int NOT NULL AUTO_INCREMENT,
  `avaliacao_id` int NOT NULL,
  `tipo` enum('reuniao','missao') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_evento` date NOT NULL,
  `titulo` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `descricao` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ordem` int NOT NULL,
  `data_criacao` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_avaliacao` (`avaliacao_id`),
  KEY `idx_tipo` (`tipo`),
  KEY `idx_data` (`data_evento`),
  CONSTRAINT `eventos_caveira_ibfk_1` FOREIGN KEY (`avaliacao_id`) REFERENCES `avaliacoes_semestrais` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `eventos_caveira`
--

LOCK TABLES `eventos_caveira` WRITE;
/*!40000 ALTER TABLE `eventos_caveira` DISABLE KEYS */;
/*!40000 ALTER TABLE `eventos_caveira` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_movimentacoes`
--

DROP TABLE IF EXISTS `historico_movimentacoes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historico_movimentacoes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `caveira_id` int NOT NULL,
  `regional_id` int NOT NULL,
  `tipo_movimentacao` enum('entrada','promocao','rebaixamento','troca_posicao','saida') COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo_anterior` enum('Titular','Suplente') COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'NULL para entrada nova',
  `posicao_anterior` int DEFAULT NULL COMMENT 'NULL para entrada nova',
  `tipo_novo` enum('Titular','Suplente') COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'NULL para saída',
  `posicao_nova` int DEFAULT NULL COMMENT 'NULL para saída',
  `data_movimentacao` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `observacao` text COLLATE utf8mb4_unicode_ci COMMENT 'Motivo da movimentação',
  `usuario_responsavel` int DEFAULT NULL COMMENT 'Quem realizou a ação',
  PRIMARY KEY (`id`),
  KEY `idx_caveira` (`caveira_id`),
  KEY `idx_regional` (`regional_id`),
  KEY `idx_data` (`data_movimentacao`),
  CONSTRAINT `fk_historico_caveira` FOREIGN KEY (`caveira_id`) REFERENCES `caveiras` (`codigo`) ON DELETE CASCADE,
  CONSTRAINT `fk_historico_regional` FOREIGN KEY (`regional_id`) REFERENCES `regionais` (`codigo`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=114 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_movimentacoes`
--

LOCK TABLES `historico_movimentacoes` WRITE;
/*!40000 ALTER TABLE `historico_movimentacoes` DISABLE KEYS */;
INSERT INTO `historico_movimentacoes` VALUES (1,1,2,'entrada',NULL,NULL,'Titular',1,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(2,22,2,'entrada',NULL,NULL,'Titular',2,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(3,23,2,'entrada',NULL,NULL,'Titular',3,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(4,24,2,'entrada',NULL,NULL,'Titular',4,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(6,26,2,'entrada',NULL,NULL,'Titular',6,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(8,28,2,'entrada',NULL,NULL,'Titular',8,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(10,30,2,'entrada',NULL,NULL,'Titular',10,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(12,32,2,'entrada',NULL,NULL,'Suplente',2,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(13,33,2,'entrada',NULL,NULL,'Suplente',3,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(14,34,2,'entrada',NULL,NULL,'Suplente',4,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(15,35,2,'entrada',NULL,NULL,'Suplente',5,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(16,36,2,'entrada',NULL,NULL,'Suplente',6,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(17,37,2,'entrada',NULL,NULL,'Suplente',7,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(18,38,2,'entrada',NULL,NULL,'Suplente',8,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(19,39,2,'entrada',NULL,NULL,'Suplente',9,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(21,41,3,'entrada',NULL,NULL,'Titular',1,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(22,202,3,'entrada',NULL,NULL,'Titular',2,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(23,203,3,'entrada',NULL,NULL,'Titular',3,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(24,204,3,'entrada',NULL,NULL,'Titular',4,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(25,205,3,'entrada',NULL,NULL,'Titular',5,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(26,206,3,'entrada',NULL,NULL,'Titular',6,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(27,215,3,'entrada',NULL,NULL,'Titular',7,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(28,208,3,'entrada',NULL,NULL,'Titular',8,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(29,209,3,'entrada',NULL,NULL,'Titular',9,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(30,211,3,'entrada',NULL,NULL,'Suplente',1,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(31,212,3,'entrada',NULL,NULL,'Suplente',2,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(32,213,3,'entrada',NULL,NULL,'Suplente',3,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(33,214,3,'entrada',NULL,NULL,'Suplente',4,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(34,216,3,'entrada',NULL,NULL,'Suplente',6,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(35,218,3,'entrada',NULL,NULL,'Suplente',8,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(36,219,3,'entrada',NULL,NULL,'Suplente',9,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(37,220,3,'entrada',NULL,NULL,'Suplente',10,'2025-12-21 22:54:46','Migração de dados existentes',NULL),(64,214,3,'promocao','Suplente',4,'Titular',10,'2025-12-21 23:04:19','Atualização automática via trigger',NULL),(65,214,3,'rebaixamento','Titular',10,'Suplente',4,'2025-12-21 23:17:39','Atualização automática via trigger',NULL),(66,221,4,'entrada',NULL,NULL,'Titular',1,'2026-01-05 23:34:02','Cadastro inicial',1),(67,222,4,'entrada',NULL,NULL,'Titular',4,'2026-01-05 23:34:02','Cadastro inicial',1),(68,223,4,'entrada',NULL,NULL,'Titular',5,'2026-01-05 23:34:02','Cadastro inicial',1),(69,224,4,'entrada',NULL,NULL,'Titular',7,'2026-01-05 23:34:02','Cadastro inicial',1),(70,225,4,'entrada',NULL,NULL,'Titular',9,'2026-01-05 23:34:02','Cadastro inicial',1),(71,226,4,'entrada',NULL,NULL,'Suplente',5,'2026-01-05 23:34:02','Cadastro inicial',1),(72,224,4,'troca_posicao','Titular',7,'Titular',3,'2026-01-05 23:38:29','Atualização automática via trigger',NULL),(73,226,4,'promocao','Suplente',5,'Titular',7,'2026-01-05 23:38:44','Atualização automática via trigger',NULL),(74,223,4,'troca_posicao','Titular',5,'Titular',6,'2026-01-05 23:38:53','Atualização automática via trigger',NULL),(75,227,4,'entrada',NULL,NULL,'Titular',2,'2026-01-05 23:41:25','Cadastro inicial',1),(76,228,4,'entrada',NULL,NULL,'Titular',5,'2026-01-05 23:41:25','Cadastro inicial',1),(77,229,4,'entrada',NULL,NULL,'Titular',8,'2026-01-05 23:41:25','Cadastro inicial',1),(78,230,4,'entrada',NULL,NULL,'Titular',10,'2026-01-05 23:41:25','Cadastro inicial',1),(79,231,4,'entrada',NULL,NULL,'Suplente',1,'2026-01-05 23:41:25','Cadastro inicial',1),(80,232,4,'entrada',NULL,NULL,'Suplente',2,'2026-01-05 23:41:25','Cadastro inicial',1),(81,233,4,'entrada',NULL,NULL,'Suplente',3,'2026-01-05 23:41:25','Cadastro inicial',1),(82,234,4,'entrada',NULL,NULL,'Suplente',4,'2026-01-05 23:41:25','Cadastro inicial',1),(83,235,4,'entrada',NULL,NULL,'Suplente',5,'2026-01-05 23:41:25','Cadastro inicial',1),(84,236,4,'entrada',NULL,NULL,'Suplente',6,'2026-01-05 23:41:25','Cadastro inicial',1),(85,237,4,'entrada',NULL,NULL,'Suplente',7,'2026-01-05 23:41:25','Cadastro inicial',1),(86,238,4,'entrada',NULL,NULL,'Suplente',8,'2026-01-05 23:41:25','Cadastro inicial',1),(87,239,4,'entrada',NULL,NULL,'Suplente',9,'2026-01-05 23:41:25','Cadastro inicial',1),(88,240,4,'entrada',NULL,NULL,'Suplente',10,'2026-01-05 23:41:25','Cadastro inicial',1),(89,24,2,'saida',NULL,NULL,NULL,NULL,'2026-01-05 23:55:37','Removido pelo formulário',1),(94,35,2,'saida',NULL,NULL,NULL,NULL,'2026-01-05 23:56:35','Removido pelo formulário',1),(96,39,2,'saida',NULL,NULL,NULL,NULL,'2026-01-05 23:57:57','Removido pelo formulário',1),(97,33,2,'promocao','Suplente',3,'Titular',7,'2026-01-06 00:24:08','Atualização automática via trigger',NULL),(98,34,2,'promocao','Suplente',4,'Titular',5,'2026-01-06 00:25:05','Atualização automática via trigger',NULL),(99,32,2,'troca_posicao','Suplente',2,'Suplente',999,'2026-01-06 00:25:21','Atualização automática via trigger',NULL),(100,30,2,'rebaixamento','Titular',10,'Suplente',2,'2026-01-06 00:25:21','Atualização automática via trigger',NULL),(101,32,2,'promocao','Suplente',999,'Titular',10,'2026-01-06 00:25:21','Atualização automática via trigger',NULL),(102,30,2,'promocao','Suplente',2,'Titular',9,'2026-01-06 00:25:34','Atualização automática via trigger',NULL),(103,36,2,'troca_posicao','Suplente',6,'Suplente',1,'2026-01-06 00:26:35','Atualização automática via trigger',NULL),(104,37,2,'troca_posicao','Suplente',7,'Suplente',10,'2026-01-06 00:26:46','Atualização automática via trigger',NULL),(105,38,2,'troca_posicao','Suplente',8,'Suplente',2,'2026-01-06 00:27:00','Atualização automática via trigger',NULL),(106,24,2,'entrada',NULL,NULL,'Titular',4,'2026-01-06 00:28:28','Reativado',1),(107,241,2,'entrada',NULL,NULL,'Suplente',3,'2026-01-06 00:28:28','Cadastro inicial',1),(108,242,2,'entrada',NULL,NULL,'Suplente',4,'2026-01-06 00:28:28','Cadastro inicial',1),(109,35,2,'entrada',NULL,NULL,'Suplente',5,'2026-01-06 00:28:28','Reativado',1),(110,243,2,'entrada',NULL,NULL,'Suplente',6,'2026-01-06 00:28:28','Cadastro inicial',1),(111,244,2,'entrada',NULL,NULL,'Suplente',7,'2026-01-06 00:28:28','Cadastro inicial',1),(112,245,2,'entrada',NULL,NULL,'Suplente',8,'2026-01-06 00:28:28','Cadastro inicial',1),(113,39,2,'entrada',NULL,NULL,'Suplente',9,'2026-01-06 00:28:28','Reativado',1);
/*!40000 ALTER TABLE `historico_movimentacoes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historico_mudancas_caveira`
--

DROP TABLE IF EXISTS `historico_mudancas_caveira`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historico_mudancas_caveira` (
  `id` int NOT NULL AUTO_INCREMENT,
  `avaliacao_id` int NOT NULL,
  `caveira_id` int NOT NULL,
  `tipo_mudanca` enum('titular_para_suplente','suplente_removido','removido_sem_presenca') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `percentual_presenca` decimal(5,2) DEFAULT NULL,
  `motivo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `data_mudanca` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `executado_por` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_avaliacao` (`avaliacao_id`),
  KEY `idx_caveira` (`caveira_id`),
  CONSTRAINT `historico_mudancas_caveira_ibfk_1` FOREIGN KEY (`avaliacao_id`) REFERENCES `avaliacoes_semestrais` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historico_mudancas_caveira`
--

LOCK TABLES `historico_mudancas_caveira` WRITE;
/*!40000 ALTER TABLE `historico_mudancas_caveira` DISABLE KEYS */;
/*!40000 ALTER TABLE `historico_mudancas_caveira` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `insights`
--

DROP TABLE IF EXISTS `insights`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `insights` (
  `codigo` int NOT NULL AUTO_INCREMENT,
  `divisao_id` int NOT NULL,
  `numero_insight` varchar(50) NOT NULL,
  `total_integrantes` int NOT NULL DEFAULT '0',
  `total_respostas` int NOT NULL DEFAULT '0',
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`codigo`),
  KEY `idx_divisao` (`divisao_id`),
  KEY `idx_numero` (`numero_insight`),
  CONSTRAINT `insights_ibfk_1` FOREIGN KEY (`divisao_id`) REFERENCES `divisoes` (`codigo`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `insights`
--

LOCK TABLES `insights` WRITE;
/*!40000 ALTER TABLE `insights` DISABLE KEYS */;
/*!40000 ALTER TABLE `insights` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `presencas_caveira`
--

DROP TABLE IF EXISTS `presencas_caveira`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `presencas_caveira` (
  `codigo` int NOT NULL AUTO_INCREMENT,
  `reuniao_id` int NOT NULL,
  `caveira_id` int NOT NULL,
  `status` enum('Presente','Falta') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`codigo`),
  UNIQUE KEY `unique_presenca` (`reuniao_id`,`caveira_id`),
  KEY `caveira_id` (`caveira_id`),
  KEY `idx_reuniao` (`reuniao_id`),
  CONSTRAINT `presencas_caveira_ibfk_1` FOREIGN KEY (`reuniao_id`) REFERENCES `reunioes_caveira` (`codigo`) ON DELETE CASCADE,
  CONSTRAINT `presencas_caveira_ibfk_2` FOREIGN KEY (`caveira_id`) REFERENCES `caveiras` (`codigo`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=589 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presencas_caveira`
--

LOCK TABLES `presencas_caveira` WRITE;
/*!40000 ALTER TABLE `presencas_caveira` DISABLE KEYS */;
INSERT INTO `presencas_caveira` VALUES (421,19,41,'Presente'),(422,19,202,'Presente'),(423,19,203,'Presente'),(424,19,204,'Presente'),(425,19,205,'Presente'),(426,19,206,'Presente'),(428,19,208,'Presente'),(429,19,209,'Presente'),(431,19,211,'Presente'),(432,19,212,'Presente'),(434,19,214,'Presente'),(436,19,216,'Presente'),(439,19,219,'Presente'),(441,20,41,'Presente'),(442,20,202,'Presente'),(443,20,203,'Presente'),(444,20,204,'Presente'),(445,20,205,'Falta'),(446,20,206,'Falta'),(448,20,208,'Presente'),(449,20,209,'Presente'),(451,20,211,'Falta'),(452,20,212,'Presente'),(453,20,213,'Presente'),(454,20,214,'Presente'),(455,20,215,'Presente'),(456,20,216,'Presente'),(458,20,218,'Presente'),(459,20,219,'Presente'),(460,20,220,'Presente'),(461,21,221,'Presente'),(462,21,222,'Presente'),(463,21,223,'Presente'),(464,21,224,'Presente'),(465,21,225,'Presente'),(466,21,226,'Presente'),(467,22,221,'Presente'),(468,22,222,'Presente'),(469,22,223,'Presente'),(470,22,224,'Presente'),(471,22,225,'Presente'),(472,22,226,'Presente'),(473,23,221,'Presente'),(474,23,227,'Presente'),(475,23,224,'Presente'),(476,23,222,'Presente'),(477,23,228,'Presente'),(478,23,223,'Presente'),(479,23,226,'Presente'),(480,23,229,'Presente'),(481,23,225,'Presente'),(482,23,230,'Presente'),(483,23,231,'Presente'),(484,23,232,'Presente'),(485,23,233,'Presente'),(486,23,234,'Presente'),(487,23,235,'Presente'),(488,23,236,'Presente'),(489,23,237,'Presente'),(490,23,238,'Presente'),(491,23,239,'Presente'),(492,23,240,'Presente'),(505,25,1,'Presente'),(506,25,22,'Presente'),(507,25,23,'Presente'),(508,25,26,'Falta'),(509,25,28,'Presente'),(510,25,30,'Presente'),(511,25,32,'Falta'),(512,25,33,'Falta'),(513,25,34,'Falta'),(514,25,36,'Presente'),(515,25,37,'Presente'),(516,25,38,'Presente'),(517,26,1,'Presente'),(518,26,22,'Presente'),(519,26,23,'Presente'),(520,26,26,'Presente'),(521,26,28,'Falta'),(522,26,30,'Presente'),(523,26,32,'Presente'),(524,26,33,'Presente'),(525,26,34,'Presente'),(526,26,36,'Presente'),(527,26,37,'Presente'),(528,26,38,'Presente'),(569,27,1,'Presente'),(570,27,22,'Falta'),(571,27,23,'Presente'),(572,27,24,'Presente'),(573,27,34,'Presente'),(574,27,26,'Presente'),(575,27,33,'Presente'),(576,27,28,'Presente'),(577,27,30,'Presente'),(578,27,32,'Presente'),(579,27,36,'Falta'),(580,27,38,'Presente'),(581,27,241,'Presente'),(582,27,242,'Presente'),(583,27,35,'Presente'),(584,27,243,'Presente'),(585,27,244,'Presente'),(586,27,245,'Presente'),(587,27,39,'Presente'),(588,27,37,'Presente');
/*!40000 ALTER TABLE `presencas_caveira` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `presencas_eventos_caveira`
--

DROP TABLE IF EXISTS `presencas_eventos_caveira`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `presencas_eventos_caveira` (
  `codigo` int NOT NULL AUTO_INCREMENT,
  `evento_id` int NOT NULL,
  `caveira_id` int NOT NULL,
  `presente` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1 = Presente, 0 = Falta',
  `data_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`codigo`),
  UNIQUE KEY `unique_presenca` (`evento_id`,`caveira_id`),
  KEY `idx_evento` (`evento_id`),
  KEY `idx_caveira` (`caveira_id`),
  CONSTRAINT `presencas_eventos_caveira_ibfk_1` FOREIGN KEY (`evento_id`) REFERENCES `eventos_caveira` (`id`) ON DELETE CASCADE,
  CONSTRAINT `presencas_eventos_caveira_ibfk_2` FOREIGN KEY (`caveira_id`) REFERENCES `caveiras` (`codigo`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presencas_eventos_caveira`
--

LOCK TABLES `presencas_eventos_caveira` WRITE;
/*!40000 ALTER TABLE `presencas_eventos_caveira` DISABLE KEYS */;
/*!40000 ALTER TABLE `presencas_eventos_caveira` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `presencas_reuniao_operacional`
--

DROP TABLE IF EXISTS `presencas_reuniao_operacional`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `presencas_reuniao_operacional` (
  `codigo` int NOT NULL AUTO_INCREMENT,
  `reuniao_id` int NOT NULL,
  `subdiretor_id` int NOT NULL,
  `status` enum('Presente','Falta') NOT NULL,
  PRIMARY KEY (`codigo`),
  UNIQUE KEY `unique_presenca` (`reuniao_id`,`subdiretor_id`),
  KEY `subdiretor_id` (`subdiretor_id`),
  KEY `idx_reuniao` (`reuniao_id`),
  CONSTRAINT `presencas_reuniao_operacional_ibfk_1` FOREIGN KEY (`reuniao_id`) REFERENCES `reunioes_operacionais` (`codigo`) ON DELETE CASCADE,
  CONSTRAINT `presencas_reuniao_operacional_ibfk_2` FOREIGN KEY (`subdiretor_id`) REFERENCES `usuarios` (`codigo`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presencas_reuniao_operacional`
--

LOCK TABLES `presencas_reuniao_operacional` WRITE;
/*!40000 ALTER TABLE `presencas_reuniao_operacional` DISABLE KEYS */;
/*!40000 ALTER TABLE `presencas_reuniao_operacional` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `regionais`
--

DROP TABLE IF EXISTS `regionais`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `regionais` (
  `codigo` int NOT NULL AUTO_INCREMENT,
  `nome_regional` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `diretor` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Nome do Diretor Regional',
  `telefone_diretor` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Telefone do Diretor Regional',
  `comando_id` int NOT NULL,
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`codigo`),
  KEY `idx_comando` (`comando_id`),
  CONSTRAINT `regionais_ibfk_1` FOREIGN KEY (`comando_id`) REFERENCES `comandos` (`codigo`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `regionais`
--

LOCK TABLES `regionais` WRITE;
/*!40000 ALTER TABLE `regionais` DISABLE KEYS */;
INSERT INTO `regionais` VALUES (1,'SINOP',NULL,NULL,1,'2025-12-08 02:36:11'),(2,'RONDÔNIA','Luciano','69999511817',1,'2025-12-08 02:41:46'),(3,'CUIABÁ',NULL,NULL,1,'2025-12-09 01:30:09'),(4,'ACRE','Oliveira','68999398016',1,'2025-12-09 01:30:15'),(5,'REGIONAL1','Teste','69999999999',2,'2025-12-25 02:28:08');
/*!40000 ALTER TABLE `regionais` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reunioes_caveira`
--

DROP TABLE IF EXISTS `reunioes_caveira`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reunioes_caveira` (
  `codigo` int NOT NULL AUTO_INCREMENT,
  `regional_id` int NOT NULL,
  `tipo` enum('Reunião','Missão') COLLATE utf8mb4_unicode_ci NOT NULL,
  `data` date NOT NULL,
  `descricao` text COLLATE utf8mb4_unicode_ci,
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`codigo`),
  KEY `idx_regional_data` (`regional_id`,`data`),
  CONSTRAINT `reunioes_caveira_ibfk_1` FOREIGN KEY (`regional_id`) REFERENCES `regionais` (`codigo`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reunioes_caveira`
--

LOCK TABLES `reunioes_caveira` WRITE;
/*!40000 ALTER TABLE `reunioes_caveira` DISABLE KEYS */;
INSERT INTO `reunioes_caveira` VALUES (19,3,'Reunião','2025-08-21','leitura manual caveira','2025-12-18 00:18:32'),(20,3,'Reunião','2025-10-27','Leitura manual caveira','2025-12-18 00:22:42'),(21,4,'Reunião','2025-08-28','Leitura manual caveira','2026-01-05 23:34:48'),(22,4,'Reunião','2025-10-30','Leitura manual caveira','2026-01-05 23:36:36'),(23,4,'Reunião','2025-12-12','Reunião de fechamento semestral','2026-01-05 23:42:21'),(25,2,'Reunião','2025-08-28','Leitura manual caveira','2026-01-05 23:59:56'),(26,2,'Reunião','2025-10-30','Leitura do manual caveira','2026-01-06 00:07:14'),(27,2,'Reunião','2025-12-30','Fechamento semestral caveiras','2026-01-06 00:30:17');
/*!40000 ALTER TABLE `reunioes_caveira` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reunioes_operacionais`
--

DROP TABLE IF EXISTS `reunioes_operacionais`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reunioes_operacionais` (
  `codigo` int NOT NULL AUTO_INCREMENT,
  `regional_id` int NOT NULL,
  `data` date NOT NULL,
  `descricao` text,
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`codigo`),
  KEY `idx_regional_data` (`regional_id`,`data`),
  CONSTRAINT `reunioes_operacionais_ibfk_1` FOREIGN KEY (`regional_id`) REFERENCES `regionais` (`codigo`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reunioes_operacionais`
--

LOCK TABLES `reunioes_operacionais` WRITE;
/*!40000 ALTER TABLE `reunioes_operacionais` DISABLE KEYS */;
/*!40000 ALTER TABLE `reunioes_operacionais` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `codigo` int NOT NULL AUTO_INCREMENT,
  `nome_colete` varchar(100) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `senha` varchar(32) NOT NULL,
  `email` varchar(100) NOT NULL DEFAULT '',
  `primeira_senha` tinyint(1) DEFAULT '0',
  `cargo` enum('admin','CMD Operacional','Operacional','Subdiretor','01 Caveira') NOT NULL,
  `tipo_caveira` enum('titular','suplente') DEFAULT NULL,
  `numero_caveira` int DEFAULT NULL,
  `regional_id` int DEFAULT NULL,
  `divisao_id` int DEFAULT NULL,
  `comando_id` int DEFAULT NULL,
  `data_cadastro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`codigo`),
  UNIQUE KEY `usuario` (`usuario`),
  KEY `divisao_id` (`divisao_id`),
  KEY `comando_id` (`comando_id`),
  KEY `idx_cargo` (`cargo`),
  KEY `idx_regional` (`regional_id`),
  KEY `idx_tipo_caveira` (`tipo_caveira`),
  CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`regional_id`) REFERENCES `regionais` (`codigo`) ON DELETE SET NULL,
  CONSTRAINT `usuarios_ibfk_2` FOREIGN KEY (`divisao_id`) REFERENCES `divisoes` (`codigo`) ON DELETE SET NULL,
  CONSTRAINT `usuarios_ibfk_3` FOREIGN KEY (`comando_id`) REFERENCES `comandos` (`codigo`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'Administrador','admin','5f4dcc3b5aa765d61d8327deb882cf99','santanatattooro@gmail.com',0,'admin',NULL,NULL,NULL,NULL,NULL,'2025-12-08 01:38:40'),(2,'Forneck','forneck','e10adc3949ba59abbe56e057f20f883e','forneck@gmail.com',0,'01 Caveira','titular',1,1,1,1,'2025-12-08 02:40:33'),(3,'Emerson','emerson','e10adc3949ba59abbe56e057f20f883e','',0,'Operacional',NULL,NULL,2,NULL,1,'2025-12-08 02:43:33'),(4,'Batistti','batistti','e10adc3949ba59abbe56e057f20f883e','',0,'01 Caveira',NULL,NULL,3,20,1,'2025-12-09 01:59:25'),(5,'Santiago','santiago','5f4dcc3b5aa765d61d8327deb882cf99','',0,'Operacional',NULL,NULL,3,NULL,1,'2025-12-09 03:11:23'),(7,'Allan','allan','e10adc3949ba59abbe56e057f20f883e','allan@gmail.com',1,'01 Caveira',NULL,NULL,4,23,1,'2025-12-17 03:17:44'),(8,'Santana','santana','5f4dcc3b5aa765d61d8327deb882cf99','santanabassro@gmail.com',0,'CMD Operacional',NULL,NULL,NULL,NULL,1,'2025-12-25 02:21:32'),(9,'Erisvan','erisvan','e10adc3949ba59abbe56e057f20f883e','erisvan@gmail.com',1,'Operacional',NULL,NULL,4,NULL,1,'2026-01-05 23:44:15'),(10,'Nailton','nailton','e10adc3949ba59abbe56e057f20f883e','nailton@gmail.com',1,'01 Caveira',NULL,NULL,2,2,1,'2026-01-05 23:45:43'),(11,'Theo','theo','e10adc3949ba59abbe56e057f20f883e','theo@gmail.com',1,'Subdiretor',NULL,NULL,2,5,1,'2026-01-12 22:11:10');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `vw_caveiras_ativos`
--

DROP TABLE IF EXISTS `vw_caveiras_ativos`;
/*!50001 DROP VIEW IF EXISTS `vw_caveiras_ativos`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `vw_caveiras_ativos` AS SELECT 
 1 AS `codigo`,
 1 AS `regional_id`,
 1 AS `posicao`,
 1 AS `tipo`,
 1 AS `nome_colete`,
 1 AS `data_cadastro`,
 1 AS `data_entrada`,
 1 AS `data_saida`,
 1 AS `status`,
 1 AS `observacoes`,
 1 AS `nome_regional`,
 1 AS `total_presencas`,
 1 AS `total_faltas`,
 1 AS `total_movimentacoes`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `vw_historico_completo`
--

DROP TABLE IF EXISTS `vw_historico_completo`;
/*!50001 DROP VIEW IF EXISTS `vw_historico_completo`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `vw_historico_completo` AS SELECT 
 1 AS `id`,
 1 AS `caveira_id`,
 1 AS `regional_id`,
 1 AS `tipo_movimentacao`,
 1 AS `tipo_anterior`,
 1 AS `posicao_anterior`,
 1 AS `tipo_novo`,
 1 AS `posicao_nova`,
 1 AS `data_movimentacao`,
 1 AS `observacao`,
 1 AS `usuario_responsavel`,
 1 AS `nome_colete`,
 1 AS `nome_regional`,
 1 AS `responsavel_nome`,
 1 AS `descricao_movimentacao`*/;
SET character_set_client = @saved_cs_client;

--
-- Final view structure for view `vw_caveiras_ativos`
--

/*!50001 DROP VIEW IF EXISTS `vw_caveiras_ativos`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vw_caveiras_ativos` AS select `c`.`codigo` AS `codigo`,`c`.`regional_id` AS `regional_id`,`c`.`posicao` AS `posicao`,`c`.`tipo` AS `tipo`,`c`.`nome_colete` AS `nome_colete`,`c`.`data_cadastro` AS `data_cadastro`,`c`.`data_entrada` AS `data_entrada`,`c`.`data_saida` AS `data_saida`,`c`.`status` AS `status`,`c`.`observacoes` AS `observacoes`,`r`.`nome_regional` AS `nome_regional`,(select count(0) from `presencas_eventos_caveira` `pec` where ((`pec`.`caveira_id` = `c`.`codigo`) and (`pec`.`presente` = 1))) AS `total_presencas`,(select count(0) from `presencas_eventos_caveira` `pec` where ((`pec`.`caveira_id` = `c`.`codigo`) and (`pec`.`presente` = 0))) AS `total_faltas`,(select count(0) from `historico_movimentacoes` `hm` where (`hm`.`caveira_id` = `c`.`codigo`)) AS `total_movimentacoes` from (`caveiras` `c` join `regionais` `r` on((`c`.`regional_id` = `r`.`codigo`))) where (`c`.`status` = 'ativo') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `vw_historico_completo`
--

/*!50001 DROP VIEW IF EXISTS `vw_historico_completo`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `vw_historico_completo` AS select `hm`.`id` AS `id`,`hm`.`caveira_id` AS `caveira_id`,`hm`.`regional_id` AS `regional_id`,`hm`.`tipo_movimentacao` AS `tipo_movimentacao`,`hm`.`tipo_anterior` AS `tipo_anterior`,`hm`.`posicao_anterior` AS `posicao_anterior`,`hm`.`tipo_novo` AS `tipo_novo`,`hm`.`posicao_nova` AS `posicao_nova`,`hm`.`data_movimentacao` AS `data_movimentacao`,`hm`.`observacao` AS `observacao`,`hm`.`usuario_responsavel` AS `usuario_responsavel`,`c`.`nome_colete` AS `nome_colete`,`r`.`nome_regional` AS `nome_regional`,`u`.`nome_colete` AS `responsavel_nome`,(case when (`hm`.`tipo_movimentacao` = 'entrada') then concat('Entrou como ',`hm`.`tipo_novo`,' posição ',`hm`.`posicao_nova`) when (`hm`.`tipo_movimentacao` = 'promocao') then concat('Promovido de ',`hm`.`tipo_anterior`,' para ',`hm`.`tipo_novo`,' posição ',`hm`.`posicao_nova`) when (`hm`.`tipo_movimentacao` = 'rebaixamento') then concat('Movido de ',`hm`.`tipo_anterior`,' para ',`hm`.`tipo_novo`,' posição ',`hm`.`posicao_nova`) when (`hm`.`tipo_movimentacao` = 'troca_posicao') then concat('Mudou de posição ',`hm`.`posicao_anterior`,' para ',`hm`.`posicao_nova`) when (`hm`.`tipo_movimentacao` = 'saida') then 'Saiu da equipe' else 'Movimentação desconhecida' end) AS `descricao_movimentacao` from (((`historico_movimentacoes` `hm` join `caveiras` `c` on((`hm`.`caveira_id` = `c`.`codigo`))) join `regionais` `r` on((`hm`.`regional_id` = `r`.`codigo`))) left join `usuarios` `u` on((`hm`.`usuario_responsavel` = `u`.`codigo`))) order by `hm`.`data_movimentacao` desc */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-01-14 20:07:01
