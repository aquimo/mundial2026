<?php
/**
 * Ad Repository - Mundial 2026
 * Gerencia a persistência de anúncios no banco de dados
 */

require_once __DIR__ . '/BaseRepository.php';

class AdRepository extends BaseRepository {
    protected $table = 'ads';

    /**
     * Construtor
     */
    public function __construct() {
        parent::__construct();
    }

    /**
     * Cria um novo anúncio no banco de dados.
     * @param array $data Dados do anúncio.
     * @return int|false ID do novo anúncio ou false em caso de erro.
     */
    public function create($data) {
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        return parent::create($data);
    }

    /**
     * Atualiza um anúncio existente no banco de dados.
     * @param int $id ID do anúncio a ser atualizado.
     * @param array $data Novos dados do anúncio.
     * @return bool True se a atualização foi bem-sucedida, false caso contrário.
     */
    public function update($id, $data) {
        $data['updated_at'] = date('Y-m-d H:i:s');
        return parent::update($id, $data);
    }

    /**
     * Exclui um anúncio do banco de dados.
     * @param int $id ID do anúncio a ser excluído.
     * @return bool True se a exclusão foi bem-sucedida, false caso contrário.
     */
    public function delete($id) {
        return parent::delete($id);
    }

    /**
     * Obtém todos os anúncios, ordenados por prioridade e status.
     * @return array Lista de anúncios.
     */
    public function all() {
        $stmt = $this->connection->prepare("SELECT * FROM {$this->table} ORDER BY ativo DESC, prioridade DESC, nome ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Alterna o status (ativo/inativo) de um anúncio.
     * @param int $id ID do anúncio.
     * @return bool True se a atualização foi bem-sucedida, false caso contrário.
     */
    public function toggleStatus(int $id): bool {
        $ad = $this->find($id);
        if (!$ad) {
            return false;
        }
        $newStatus = $ad['ativo'] ? 0 : 1;
        return $this->update($id, ['ativo' => $newStatus]);
    }

    // Métodos adicionais podem ser implementados aqui, como:
    // - getAdsByPosition($position)
    // - getActiveAds()
    // - getExpiredAds()
}