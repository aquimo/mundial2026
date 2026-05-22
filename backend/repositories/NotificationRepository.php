<?php
/**
 * Notification Repository - Mundial 2026
 * Gerenciamento de notificações
 */

require_once __DIR__ . '/BaseRepository.php';

class NotificationRepository extends BaseRepository {
    
    protected $table = 'notifications';
    
    /**
     * Criar notificação
     */
    public function create($data) {
        $sql = "INSERT INTO notifications (user_id, tipo, titulo, mensagem, dados, lida, push_enviada) 
                VALUES (:user_id, :tipo, :titulo, :mensagem, :dados, :lida, :push_enviada)";
        
        $params = [
            ':user_id' => $data['user_id'],
            ':tipo' => $data['type'],
            ':titulo' => $data['title'],
            ':mensagem' => $data['message'],
            ':dados' => isset($data['data']) ? json_encode($data['data']) : null,
            ':lida' => $data['read'] ?? false,
            ':push_enviada' => $data['push_sent'] ?? false
        ];
        
        return $this->execute($sql, $params);
    }
    
    /**
     * Obter notificações do usuário
     */
    public function getUserNotifications($userId, $limit = 20, $offset = 0, $unreadOnly = false) {
        $sql = "SELECT * FROM notifications WHERE user_id = :user_id";
        $params = [':user_id' => $userId];
        
        if ($unreadOnly) {
            $sql .= " AND lida = 0";
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        
        return $this->query($sql, $params);
    }
    
    /**
     * Contar notificações do usuário
     */
    public function countUserNotifications($userId, $unreadOnly = false) {
        $sql = "SELECT COUNT(*) as total FROM notifications WHERE user_id = :user_id";
        $params = [':user_id' => $userId];
        
        if ($unreadOnly) {
            $sql .= " AND lida = 0";
        }
        
        $result = $this->query($sql, $params);
        return $result ? $result[0]['total'] : 0;
    }
    
    /**
     * Marcar notificação como lida
     */
    public function markAsRead($notificationId, $userId = null) {
        $sql = "UPDATE notifications SET lida = 1 WHERE id = :id";
        $params = [':id' => $notificationId];
        
        if ($userId) {
            $sql .= " AND user_id = :user_id";
            $params[':user_id'] = $userId;
        }
        
        return $this->execute($sql, $params);
    }
    
    /**
     * Marcar todas as notificações do usuário como lidas
     */
    public function markAllAsRead($userId) {
        $sql = "UPDATE notifications SET lida = 1 WHERE user_id = :user_id AND lida = 0";
        return $this->execute($sql, [':user_id' => $userId]);
    }
    
    /**
     * Marcar notificação como enviada por push
     */
    public function markAsPushSent($notificationId) {
        $sql = "UPDATE notifications SET push_enviada = 1 WHERE id = :id";
        return $this->execute($sql, [':id' => $notificationId]);
    }
    
    /**
     * Excluir notificação
     */
    public function delete($notificationId, $userId = null) {
        $sql = "DELETE FROM notifications WHERE id = :id";
        $params = [':id' => $notificationId];
        
        if ($userId) {
            $sql .= " AND user_id = :user_id";
            $params[':user_id'] = $userId;
        }
        
        return $this->execute($sql, $params);
    }
    
    /**
     * Limpar notificações antigas do usuário
     */
    public function cleanupOldNotifications($userId, $days = 30) {
        $sql = "DELETE FROM notifications 
                WHERE user_id = :user_id AND created_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
        
        return $this->execute($sql, [':user_id' => $userId, ':days' => $days]);
    }
    
    /**
     * Obter notificações por tipo
     */
    public function getNotificationsByType($userId, $type, $limit = 10) {
        $sql = "SELECT * FROM notifications 
                WHERE user_id = :user_id AND tipo = :tipo
                ORDER BY created_at DESC 
                LIMIT :limit";
        
        return $this->query($sql, [
            ':user_id' => $userId,
            ':tipo' => $type,
            ':limit' => $limit
        ]);
    }
    
    /**
     * Obter estatísticas de notificações
     */
    public function getNotificationStats($userId) {
        $sql = "SELECT 
                COUNT(*) as total,
                COUNT(CASE WHEN lida = 0 THEN 1 END) as unread,
                COUNT(CASE WHEN lida = 1 THEN 1 END) as read,
                COUNT(CASE WHEN push_enviada = 1 THEN 1 END) as push_sent,
                COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as today,
                COUNT(CASE WHEN DATE(created_at) = CURDATE() - INTERVAL 1 DAY THEN 1 END) as yesterday
                FROM notifications 
                WHERE user_id = :user_id";
        
        $result = $this->query($sql, [':user_id' => $userId]);
        return $result ? $result[0] : null;
    }
    
    /**
     * Obter notificações não lidas recentes
     */
    public function getUnreadNotifications($userId, $limit = 5) {
        return $this->getUserNotifications($userId, $limit, 0, true);
    }
    
    /**
     * Criar notificação em massa
     */
    public function createBulk($notifications) {
        if (empty($notifications)) {
            return false;
        }
        
        $sql = "INSERT INTO notifications (user_id, tipo, titulo, mensagem, dados, lida, push_enviada) VALUES ";
        $values = [];
        $params = [];
        
        foreach ($notifications as $index => $notification) {
            $placeholders = [];
            
            $placeholders[] = ":user_id_{$index}";
            $params[":user_id_{$index}"] = $notification['user_id'];
            
            $placeholders[] = ":tipo_{$index}";
            $params[":tipo_{$index}"] = $notification['type'];
            
            $placeholders[] = ":titulo_{$index}";
            $params[":titulo_{$index}"] = $notification['title'];
            
            $placeholders[] = ":mensagem_{$index}";
            $params[":mensagem_{$index}"] = $notification['message'];
            
            $placeholders[] = ":dados_{$index}";
            $params[":dados_{$index}"] = isset($notification['data']) ? json_encode($notification['data']) : null;
            
            $placeholders[] = ":lida_{$index}";
            $params[":lida_{$index}"] = $notification['read'] ?? false;
            
            $placeholders[] = ":push_enviada_{$index}";
            $params[":push_enviada_{$index}"] = $notification['push_sent'] ?? false;
            
            $values[] = "(" . implode(', ', $placeholders) . ")";
        }
        
        $sql .= implode(', ', $values);
        
        return $this->execute($sql, $params);
    }
    
    /**
     * Obter notificações para envio por push
     */
    public function getPendingPushNotifications($limit = 50) {
        $sql = "SELECT * FROM notifications 
                WHERE push_enviada = 0 AND lida = 0
                ORDER BY created_at ASC 
                LIMIT :limit";
        
        return $this->query($sql, [':limit' => $limit]);
    }
    
    /**
     * Obter notificações por período
     */
    public function getNotificationsByPeriod($userId, $startDate, $endDate = null) {
        $sql = "SELECT * FROM notifications 
                WHERE user_id = :user_id AND created_at >= :start_date";
        
        $params = [
            ':user_id' => $userId,
            ':start_date' => $startDate
        ];
        
        if ($endDate) {
            $sql .= " AND created_at <= :end_date";
            $params[':end_date'] = $endDate;
        }
        
        $sql .= " ORDER BY created_at DESC";
        
        return $this->query($sql, $params);
    }
    
    /**
     * Verificar se usuário tem notificações não lidas
     */
    public function hasUnreadNotifications($userId) {
        $sql = "SELECT COUNT(*) as count FROM notifications 
                WHERE user_id = :user_id AND lida = 0";
        
        $result = $this->query($sql, [':user_id' => $userId]);
        return $result && $result[0]['count'] > 0;
    }
    
    /**
     * Obter tipos de notificação mais comuns para usuário
     */
    public function getMostCommonTypes($userId, $limit = 5) {
        $sql = "SELECT tipo, COUNT(*) as count 
                FROM notifications 
                WHERE user_id = :user_id
                GROUP BY tipo 
                ORDER BY count DESC 
                LIMIT :limit";
        
        return $this->query($sql, [':user_id' => $userId, ':limit' => $limit]);
    }
    
    /**
     * Excluir notificações por tipo e usuário
     */
    public function deleteByTypeAndReference($userId, $type, $referenceId = null) {
        $sql = "DELETE FROM notifications WHERE user_id = :user_id AND tipo = :tipo";
        $params = [':user_id' => $userId, ':tipo' => $type];
        
        if ($referenceId) {
            $sql .= " AND JSON_EXTRACT(dados, '$.reference_id') = :reference_id";
            $params[':reference_id'] = $referenceId;
        }
        
        return $this->execute($sql, $params);
    }
    
    /**
     * Obter notificações agendadas
     */
    public function getScheduledNotifications($scheduledFor) {
        $sql = "SELECT * FROM notifications 
                WHERE scheduled_for IS NOT NULL AND scheduled_for <= :scheduled_for
                ORDER BY scheduled_for ASC";
        
        return $this->query($sql, [':scheduled_for' => $scheduledFor]);
    }
    
    /**
     * Atualizar status de envio push em massa
     */
    public function markBulkAsPushSent($notificationIds) {
        if (empty($notificationIds)) {
            return false;
        }
        
        $placeholders = str_repeat('?,', count($notificationIds) - 1) . '?';
        $sql = "UPDATE notifications SET push_enviada = 1 WHERE id IN ({$placeholders})";
        
        return $this->execute($sql, $notificationIds);
    }
}
?>
