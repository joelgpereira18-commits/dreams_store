<?php

class CategoriaInteligentePT {
    private $pdo;
    private $dicionario_subcategorias;
    private $similaridade_minima = 0.7;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->inicializarDicionarioPT();
    }
    
    private function inicializarDicionarioPT() {
        $this->dicionario_subcategorias = [
            // Elásticos Cabelo - CORRIGIDO E COMPLETO
            'elastico' => 'Elásticos Cabelo',
            'élastico' => 'Elásticos Cabelo',
            'elasticos' => 'Elásticos Cabelo',
            'élasticos' => 'Elásticos Cabelo',
            'elástico' => 'Elásticos Cabelo',
            'elásticos' => 'Elásticos Cabelo',
            'xuxa' => 'Elásticos Cabelo',
            'xuxas' => 'Elásticos Cabelo',
            'liga' => 'Elásticos Cabelo',
            'ligas' => 'Elásticos Cabelo',
            'hair' => 'Elásticos Cabelo',
            'band' => 'Elásticos Cabelo',
            'cabelo' => 'Elásticos Cabelo',
            'cabelos' => 'Elásticos Cabelo',
            'cabeleira' => 'Elásticos Cabelo',
            
            // Brincos
            'brincos' => 'Brincos', 'brinco' => 'Brincos', 'brinc' => 'Brincos',
            'brinque' => 'Brincos', 'pendente' => 'Brincos Pendentes', 'argola' => 'Brincos Argola',
            'creole' => 'Brincos Argola', 'borboleta' => 'Brincos',
            
            // Anéis
            'anel' => 'Anéis', 'aneis' => 'Anéis', 'ane' => 'Anéis',
            'aliança' => 'Alianças', 'aliancas' => 'Alianças', 'solteiro' => 'Anéis',
            'anelamento' => 'Anéis',
            
            // Colares
            'colar' => 'Colares', 'colares' => 'Colares', 'gargantilha' => 'Gargantilhas',
            'gargantilhas' => 'Gargantilhas', 'cordão' => 'Colares', 'cordoes' => 'Colares',
            'corrente' => 'Colares', 'pingente' => 'Colares com Pingente',
            
            // Pulseiras
            'pulseira' => 'Pulseiras', 'pulseiras' => 'Pulseiras', 'pulso' => 'Pulseiras',
            'bracelete' => 'Pulseiras', 'braceletes' => 'Pulseiras', 'pulse' => 'Pulseiras',
            'pulsera' => 'Pulseiras',
            
            // Relógios
            'relogio' => 'Relógios', 'relógio' => 'Relógios', 'relogios' => 'Relógios',
            'relógios' => 'Relógios', 'cronógrafo' => 'Relógios', 'cronografo' => 'Relógios',
            'smartwatch' => 'Relógios Inteligentes',
            
            // Óculos
            'oculos' => 'Óculos', 'óculos' => 'Óculos', 'oculos-sol' => 'Óculos de Sol',
            'óculos-sol' => 'Óculos de Sol', 'grau' => 'Óculos Graduação', 'graduação' => 'Óculos Graduação',
            'lentes' => 'Óculos', 'montura' => 'Óculos',
            
            // Acessórios Cabelo
            'gancho' => 'Ganchos Cabelo', 'ganchos' => 'Ganchos Cabelo',
            'presilha' => 'Presilhas', 'presilhas' => 'Presilhas',
            'molde' => 'Moldes Cabelo', 'moldes' => 'Moldes Cabelo',
            'tiara' => 'Tiaras', 'tiaras' => 'Tiaras',
            'ganchinho' => 'Ganchos Cabelo', 'ganchinhos' => 'Ganchos Cabelo',
            
            // Bolsas e Carteiras
            'bolsa' => 'Bolsas', 'bolsas' => 'Bolsas', 'mala' => 'Bolsas',
            'saco' => 'Bolsas', 'carteira' => 'Carteiras', 'carteiras' => 'Carteiras',
            'porta-moedas' => 'Carteiras', 'porta-moeda' => 'Carteiras',
            
            // Outros Acessórios
            'broche' => 'Broches', 'broches' => 'Broches', 'alfinete' => 'Broches',
            'pins' => 'Broches', 'charms' => 'Charms', 'charme' => 'Charms',
            'piercing' => 'Piercings', 'piercings' => 'Piercings',
            'relógio-pulso' => 'Relógios', 'relogio-pulso' => 'Relógios'
        ];
    }
    
    // MÉTODOS QUE ESTAVAM EM FALTA - ADICIONEI AQUI
    private function limparTextoPT($texto) {
        $texto = mb_strtolower($texto, 'UTF-8');
        $texto = preg_replace('/[^a-záàâãéèêíïóôõöúçñ0-9\s]/u', ' ', $texto);
        $texto = preg_replace('/\s+/', ' ', $texto);
        return trim($texto);
    }
    
    private function termoInvalido($texto) {
        $termos_invalidos = [
            'piranha', 'pirranha', 'pirania', 'tubarão', 'shark', 'baleia',
            'crocodilo', 'jacaré', 'lagarto', 'leão', 'tigre', 'elefante',
            'peixe', 'animal', 'bicho'
        ];
        
        $palavras = explode(' ', $texto);
        foreach ($palavras as $palavra) {
            if (in_array($palavra, $termos_invalidos)) {
                return true;
            }
        }
        return false;
    }
    
    private function normalizarAcentosPT($texto) {
        $com_acentos = ['á', 'à', 'â', 'ã', 'é', 'è', 'ê', 'í', 'ì', 'ó', 'ò', 'ô', 'õ', 'ú', 'ù', 'ç'];
        $sem_acentos = ['a', 'a', 'a', 'a', 'e', 'e', 'e', 'i', 'i', 'o', 'o', 'o', 'o', 'u', 'u', 'c'];
        return str_replace($com_acentos, $sem_acentos, $texto);
    }
    
    private function buscaExataPT($texto_limpo) {
        $palavras = explode(' ', $texto_limpo);
        
        foreach ($palavras as $palavra) {
            if (strlen($palavra) < 3) continue;
            
            // Verificação direta
            if (isset($this->dicionario_subcategorias[$palavra])) {
                return $this->dicionario_subcategorias[$palavra];
            }
            
            // Verificação sem acentos
            $palavra_sem_acentos = $this->normalizarAcentosPT($palavra);
            if (isset($this->dicionario_subcategorias[$palavra_sem_acentos])) {
                return $this->dicionario_subcategorias[$palavra_sem_acentos];
            }
            
            // Verificar plural/singular
            $singular = $this->paraSingularPT($palavra);
            if (isset($this->dicionario_subcategorias[$singular])) {
                return $this->dicionario_subcategorias[$singular];
            }
        }
        
        return null;
    }
    
    // AGORA OS MÉTODOS PRINCIPAIS CORRETOS
    private function obterOuCriarSubcategoria($nome_produto, $categoria_id) {
        // Limpar e preparar o nome
        $nome_limpo = $this->limparTextoPT($nome_produto);
        
        // 1. Verificar termos inválidos
        if ($this->termoInvalido($nome_limpo)) {
            return $this->criarSubcategoriaEspecifica($nome_produto, $categoria_id);
        }
        
        // 2. Busca exata no dicionário
        $subcategoria = $this->buscaExataPT($nome_limpo);
        if ($subcategoria) {
            return $this->obterIdSubcategoria($subcategoria, $categoria_id);
        }
        
        // 3. Busca por similaridade
        $subcategoria = $this->buscaSimilarPT($nome_limpo);
        if ($subcategoria) {
            return $this->obterIdSubcategoria($subcategoria, $categoria_id);
        }
        
        // 4. Análise contextual
        $subcategoria = $this->analiseContextualPT($nome_limpo);
        if ($subcategoria) {
            return $this->obterIdSubcategoria($subcategoria, $categoria_id);
        }
        
        // 5. Cria subcategoria específica em vez de usar "Geral"
        return $this->criarSubcategoriaEspecifica($nome_produto, $categoria_id);
    }

    private function criarSubcategoriaEspecifica($nome_produto, $categoria_id) {
        // Extrai palavras-chave do nome para criar uma subcategoria descritiva
        $palavras_chave = $this->extrairPalavrasChave($nome_produto);
        
        if (!empty($palavras_chave)) {
            $subcategoria_nome = implode(' ', $palavras_chave);
            // Limita o tamanho do nome
            if (strlen($subcategoria_nome) > 50) {
                $subcategoria_nome = substr($subcategoria_nome, 0, 47) . '...';
            }
            return $this->obterIdSubcategoria($subcategoria_nome, $categoria_id);
        }
        
        // Fallback se não conseguir extrair palavras-chave
        return $this->obterIdSubcategoria('Acessórios Diversos', $categoria_id);
    }

    private function extrairPalavrasChave($nome_produto) {
        $nome_limpo = $this->limparTextoPT($nome_produto);
        $palavras = explode(' ', $nome_limpo);

        $palavras_chave = [];
        $stop_words = ['de', 'para', 'com', 'sem', 'em', 'por', 'os', 'as', 'um', 'uma', 'uns', 'umas'];

        foreach ($palavras as $palavra) {
            if (strlen($palavra) >= 3 && !in_array($palavra, $stop_words)) {
                $palavras_chave[] = $this->paraPluralPT(ucfirst($palavra));

                // Limita a 3-4 palavras-chave
                if (count($palavras_chave) >= 4) {
                    break;
                }
            }
        }

        return $palavras_chave;
    }
    
    // RESTANTE DO CÓDIGO PERMANECE IGUAL...
    private function analiseContextualPT($texto_limpo) {
        $padroes = [
            // ELASTICOS CABELO - REFORÇADO
            'Elásticos Cabelo' => '/élastico|elastico|elasticos|élasticos|xuxa|liga.*cabelo|hair.*band|elástico.*cabelo|cabelo.*elástico/i',
            
            // Brincos
            'Brincos' => '/brinco|pendente.*orelha|argola.*orelha|creole|borboleta.*orelha/i',
            'Brincos Pendentes' => '/pendente|pingente.*orelha|brinco.*comprido/i',
            'Brincos Argola' => '/argola|creole|circular.*orelha/i',
            
            // Anéis
            'Anéis' => '/anel\b|aneis\b|dedo|finger|aliança/i',
            'Alianças' => '/aliança|casamento|compromisso|noivado/i',
            
            // Colares
            'Colares' => '/colar\b|colares\b|cordão|corrente|pescoço|garganta/i',
            'Gargantilhas' => '/gargantilha|colar.*curto|colar.*justo/i',
            'Colares com Pingente' => '/pingente|charme|colar.*pingente|medalha/i',
            
            // Pulseiras
            'Pulseiras' => '/pulseira|pulso|bracelete|pulsera|munheca/i',
            
            // Outros Acessórios Cabelo
            'Ganchos Cabelo' => '/gancho|ganchinho|gancho.*cabelo|hair.*clip/i',
            'Presilhas' => '/presilha|molde|moldes|pinça.*cabelo/i',
            'Tiaras' => '/tiara|diadema|coroa.*cabelo/i',
            
            // Outros
            'Broches' => '/broche|alfinete|pin|badge/i',
            'Piercings' => '/piercing|body.*piercing/i'
        ];
        
        foreach ($padroes as $subcategoria => $padrao) {
            if (preg_match($padrao, $texto_limpo)) {
                return $subcategoria;
            }
        }
        
        return null;
    }
    
    private function buscaSimilarPT($texto_limpo) {
        $palavras = explode(' ', $texto_limpo);
        $melhor_similaridade = 0;
        $melhor_subcategoria = null;
        
        foreach ($palavras as $palavra) {
            if (strlen($palavra) < 3) continue;
            
            foreach ($this->dicionario_subcategorias as $chave => $subcategoria) {
                $similaridade = $this->calcularSimilaridadePT($palavra, $chave);
                
                if ($similaridade > $melhor_similaridade && $similaridade >= $this->similaridade_minima) {
                    $melhor_similaridade = $similaridade;
                    $melhor_subcategoria = $subcategoria;
                }
            }
        }
        
        return $melhor_subcategoria;
    }
    
    private function paraSingularPT($palavra) {
        $substituicoes = [
            '/ões$/' => 'ão', '/ães$/' => 'ão', '/ais$/' => 'al',
            '/éis$/' => 'el', '/óis$/' => 'ol', '/is$/' => 'il',
            '/ns$/' => 'm', '/s$/' => ''
        ];

        foreach ($substituicoes as $padrao => $substituicao) {
            $singular = preg_replace($padrao, $substituicao, $palavra);
            if ($singular != $palavra) return $singular;
        }
        return $palavra;
    }

    private function paraPluralPT($palavra) {
        if (preg_match('/ão$/', $palavra)) return preg_replace('/ão$/', 'ões', $palavra);
        if (preg_match('/õe$/', $palavra)) return preg_replace('/õe$/', 'ões', $palavra);
        if (preg_match('/al$/', $palavra)) return preg_replace('/al$/', 'ais', $palavra);
        if (preg_match('/el$/', $palavra)) return preg_replace('/el$/', 'éis', $palavra);
        if (preg_match('/ol$/', $palavra)) return preg_replace('/ol$/', 'óis', $palavra);
        if (preg_match('/il$/', $palavra)) return preg_replace('/il$/', 'is', $palavra);
        if (preg_match('/m$/', $palavra)) return preg_replace('/m$/', 'ns', $palavra);
        return $palavra . 's';
    }
    
    private function calcularSimilaridadePT($str1, $str2) {
        $len1 = strlen($str1);
        $len2 = strlen($str2);
        $max_len = max($len1, $len2);
        if ($max_len == 0) return 0;
        $distancia = levenshtein($str1, $str2);
        return 1 - ($distancia / $max_len);
    }
    
    private function obterIdSubcategoria($nome_subcategoria, $categoria_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT id FROM subcategorias WHERE nome = ?");
            $stmt->execute([$nome_subcategoria]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($resultado) return $resultado['id'];

            $stmt = $this->pdo->prepare("INSERT INTO subcategorias (nome, categoria_id, created_at) VALUES (?, ?, NOW())");
            $stmt->execute([$nome_subcategoria, $categoria_id]);
            return $this->pdo->lastInsertId();

        } catch (Exception $e) {
            error_log("Erro ao obter/criar subcategoria: " . $e->getMessage());

            $stmt = $this->pdo->prepare("SELECT id FROM subcategorias WHERE categoria_id = ? ORDER BY id LIMIT 1");
            $stmt->execute([$categoria_id]);
            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($resultado) return $resultado['id'];

            $stmt = $this->pdo->prepare("INSERT INTO subcategorias (nome, categoria_id, created_at) VALUES (?, ?, NOW())");
            $stmt->execute(['Acessórios', $categoria_id]);
            return $this->pdo->lastInsertId();
        }
    }
}

// TESTE REMOVIDO - Use ../config/config.php para conexão real
// O bloco de teste abaixo continha credenciais hardcoded e foi removido por segurança.
// Para testar, crie um ficheiro separado que use require_once '../config/config.php' e ../config/conexao.php

?>