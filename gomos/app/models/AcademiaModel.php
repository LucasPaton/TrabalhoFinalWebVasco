<?php
namespace App\Models;

use App\Config\Database;
use PDO;

/**
 * Model para gerenciamento de Academias.
 */
class AcademiaModel {
    private $db;

    public function __construct() {
        $this->db = Database::getConnection();
    }

    /**
     * Retorna todas as academias cadastradas.
     */
    public function listarTodas() {
        $sql = "SELECT * FROM academias ORDER BY total_membros DESC, nome ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Busca uma academia por ID.
     */
    public function buscarPorId($id) {
        $sql = "SELECT * FROM academias WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Pesquisa academias por nome para autocomplete (AJAX).
     */
    public function pesquisar($query) {
        $sql = "SELECT id, nome, cidade, estado, endereco 
                FROM academias 
                WHERE nome LIKE :query 
                ORDER BY nome ASC 
                LIMIT 10";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':query' => '%' . $query . '%']);
        return $stmt->fetchAll();
    }

    /**
     * Pesquisa avançada de academias com filtros de nome, cidade e estado.
     */
    public function pesquisarAvancado($nome, $cidade, $estado) {
        $sql = "SELECT * FROM academias WHERE 1=1";
        $params = [];

        if (!empty($nome)) {
            $sql .= " AND nome LIKE :nome";
            $params[':nome'] = '%' . $nome . '%';
        }

        if (!empty($cidade)) {
            $sql .= " AND cidade LIKE :cidade";
            $params[':cidade'] = '%' . $cidade . '%';
        }

        if (!empty($estado)) {
            $sql .= " AND estado = :estado";
            $params[':estado'] = $estado;
        }

        $sql .= " ORDER BY total_membros DESC, nome ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Registra um check-in de usuário em uma academia.
     */
    public function registrarCheckin($usuario_id, $academia_id, $treino_id = null, $observacao = '') {
        $sql = "INSERT INTO check_ins_academia (usuario_id, academia_id, treino_id, observacao) 
                VALUES (:usuario_id, :academia_id, :treino_id, :observacao)";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            ':usuario_id' => $usuario_id,
            ':academia_id' => $academia_id,
            ':treino_id' => $treino_id ?: null,
            ':observacao' => $observacao
        ]);

        if ($result) {
            // Check-ins não concedem mais pontos de evolução diretamente
            $uModel = new UsuarioModel();

            // Primeiro check-in desbloqueia a conquista "Membro Ativo" (ID 3 na seed)
            $uModel->desbloquearConquista($usuario_id, 3);
        }

        return $result;
    }

    /**
     * Retorna a lista de membros do GOMOS que frequentam a academia.
     */
    public function listarMembros($academia_id) {
        $sql = "SELECT id, nome, username, foto_perfil, nivel_fitness, pontos_ranking 
                FROM usuarios 
                WHERE academia_id = :academia_id AND ativo = 1 
                ORDER BY pontos_ranking DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':academia_id' => $academia_id]);
        return $stmt->fetchAll();
    }

    /**
     * Retorna o ranking das academias mais frequentadas no mês atual (por número de check-ins).
     */
    public function academiasMaisFrequentadas($limite = 5) {
        $sql = "SELECT a.*, COUNT(c.id) as total_checkins 
                FROM academias a
                LEFT JOIN check_ins_academia c ON a.id = c.academia_id 
                  AND MONTH(c.data_checkin) = MONTH(CURRENT_DATE()) 
                  AND YEAR(c.data_checkin) = YEAR(CURRENT_DATE())
                GROUP BY a.id
                ORDER BY total_checkins DESC, a.total_membros DESC 
                LIMIT :limite";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Cadastra uma nova academia (Admin).
     */
    public function criar($dados) {
        $sql = "INSERT INTO academias (nome, endereco, cidade, estado, cep, telefone, site, foto, verificada) 
                VALUES (:nome, :endereco, :cidade, :estado, :cep, :telefone, :site, :foto, :verificada)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':nome' => $dados['nome'],
            ':endereco' => $dados['endereco'],
            ':cidade' => $dados['cidade'],
            ':estado' => $dados['estado'],
            ':cep' => $dados['cep'],
            ':telefone' => $dados['telefone'] ?? null,
            ':site' => $dados['site'] ?? null,
            ':foto' => $dados['foto'] ?? 'default_academia.jpg',
            ':verificada' => $dados['verificada'] ?? 0
        ]);
    }

    /**
     * Atualiza dados de uma academia (Admin).
     */
    public function atualizar($id, $dados) {
        $sql = "UPDATE academias 
                SET nome = :nome, endereco = :endereco, cidade = :cidade, estado = :estado, 
                    cep = :cep, telefone = :telefone, site = :site, foto = :foto, verificada = :verificada 
                WHERE id = :id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':nome' => $dados['nome'],
            ':endereco' => $dados['endereco'],
            ':cidade' => $dados['cidade'],
            ':estado' => $dados['estado'],
            ':cep' => $dados['cep'],
            ':telefone' => $dados['telefone'] ?? null,
            ':site' => $dados['site'] ?? null,
            ':foto' => $dados['foto'] ?? 'default_academia.jpg',
            ':verificada' => $dados['verificada'] ?? 0
        ]);
    }

    /**
     * Exclui uma academia (Admin).
     */
    public function excluir($id) {
        // Remove a referência nas tabelas de usuários antes de excluir (segurança)
        $sql_u = "UPDATE usuarios SET academia_id = NULL WHERE academia_id = :id";
        $stmt_u = $this->db->prepare($sql_u);
        $stmt_u->execute([':id' => $id]);

        $sql = "DELETE FROM academias WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Habilita/Desabilita o selo de verificação de uma academia.
     */
    public function alterarStatusVerificacao($id, $verificada) {
        $sql = "UPDATE academias SET verificada = :verificada WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $id, ':verificada' => $verificada]);
    }
}
